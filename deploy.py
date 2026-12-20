#!/usr/bin/env python3
"""
deploy.py — Deploy the paisabot theme to the Paisabot WordPress sites over SSH.

Usage:
    python3 deploy.py --list                 # only list each site's target folders
    python3 deploy.py --dry-run qa           # show what would be sent, send nothing
    python3 deploy.py qa paisabot            # deploy specific sites
    python3 deploy.py                        # deploy all sites

CI reads the secrets HOSTING_SSH_KEY, HOSTING_SSH_HOST, HOSTING_SSH_PORT and
HOSTING_SSH_USER. On a Mac the key is ~/.ssh/paisabot_hosting_deploy.
"""

import argparse
import atexit
import os
import shlex
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path

# ── Config ──────────────────────────────────────────────────────────────────

DEFAULT_HOST = "217.21.85.66"
DEFAULT_PORT = "65002"
DEFAULT_USER = "u928714162"

HERE         = Path(__file__).resolve().parent
KNOWN_HOSTS  = HERE / "deploy_known_hosts"
LOCAL_THEME  = HERE / "themes" / "paisabot"
LOCAL_MU_DIR = HERE / "mu-plugins"

REMOTE_THEME = "wp-content/themes/paisabot"
REMOTE_MU    = "wp-content/mu-plugins"

# Each site's WordPress folder, from the hosting account's home directory.
# hi/ml/tel/qa are separate sites; ta/mr/gu/kn/bn/or are folders inside paisabot.com.
SITES = {
    "qa":       {"label": "qa.paisabot.com",  "docroot": "domains/qa.paisabot.com/public_html"},
    "paisabot": {"label": "paisabot.com",     "docroot": "domains/paisabot.com/public_html"},
    "hi":       {"label": "hi.paisabot.com",  "docroot": "domains/hi.paisabot.com/public_html"},
    "ml":       {"label": "ml.paisabot.com",  "docroot": "domains/ml.paisabot.com/public_html"},
    "tel":      {"label": "tel.paisabot.com", "docroot": "domains/tel.paisabot.com/public_html"},
    "ta":       {"label": "ta.paisabot.com",  "docroot": "domains/paisabot.com/public_html/ta"},
    "mr":       {"label": "mr.paisabot.com",  "docroot": "domains/paisabot.com/public_html/mr"},
    "gu":       {"label": "gu.paisabot.com",  "docroot": "domains/paisabot.com/public_html/gu"},
    "kn":       {"label": "kn.paisabot.com",  "docroot": "domains/paisabot.com/public_html/kn"},
    "bn":       {"label": "bn.paisabot.com",  "docroot": "domains/paisabot.com/public_html/bn"},
    "or":       {"label": "or.paisabot.com",  "docroot": "domains/paisabot.com/public_html/or"},
}

EXCLUDE = (".git", "__pycache__", "node_modules", ".DS_Store", ".gitignore", ".gitkeep")

# ── Helpers ──────────────────────────────────────────────────────────────────

def _minify(local_path, data):
    """Minify CSS/JS in-flight so the shipped assets are small while repo
    sources stay readable. No-op if the minifiers aren't installed."""
    try:
        if local_path.endswith(".css"):
            import rcssmin
            out = rcssmin.cssmin(data)
            # WordPress reads the theme's name and Version from style.css's
            # leading comment. Minifying it away made WP fall back to its own
            # version for ?ver=, so browsers kept week-old main.js/style.css
            # after every deploy (6 Dec 2026). Keep that header.
            if os.path.basename(local_path) == "style.css":
                text = data.decode("utf-8") if isinstance(data, bytes) else data
                if text.lstrip().startswith("/*"):
                    header = text[: text.index("*/") + 2] + "\n"
                    out = (header.encode("utf-8") if isinstance(out, bytes) else header) + out
            return out
        if local_path.endswith(".js") and not local_path.endswith(".min.js"):
            import rjsmin
            return rjsmin.jsmin(data)
    except Exception as e:                       # noqa: BLE001
        print(f"    (minify skipped for {os.path.basename(local_path)}: {e})")
    return data


def build(stage):
    """Copy the theme and mu-plugins into a temporary folder, with CSS/JS minified."""
    theme, mu = stage / "theme", stage / "mu"
    shutil.copytree(LOCAL_THEME, theme, ignore=shutil.ignore_patterns(*EXCLUDE))
    mu.mkdir()
    for f in sorted(LOCAL_MU_DIR.glob("*.php")):
        shutil.copy(f, mu / f.name)
    for f in theme.rglob("*"):
        if f.suffix in (".css", ".js"):
            data = f.read_bytes()
            small = _minify(str(f), data)
            if len(small) < len(data):
                f.write_bytes(small)
    set_modes(theme)
    set_modes(mu)
    return theme, mu


def connect_options():
    """ssh command + user@host. CI passes the private key itself in HOSTING_SSH_KEY;
    on a Mac the key file is used. The server's identity is pinned in
    deploy_known_hosts, so a changed or fake server is refused."""
    key = os.environ.get("HOSTING_SSH_KEY", "")
    if key:
        fd, path = tempfile.mkstemp(prefix="hosting-key-")      # created 0600
        with os.fdopen(fd, "w") as f:
            f.write(key.replace("\r\n", "\n").rstrip("\n") + "\n")
        atexit.register(lambda: os.path.exists(path) and os.remove(path))
    else:
        path = os.path.expanduser(os.environ.get("HOSTING_SSH_KEY_FILE") or "~/.ssh/paisabot_hosting_deploy")
        if os.environ.get("CI") or not os.path.exists(path):
            sys.exit("No SSH key: set the HOSTING_SSH_KEY secret (CI) or HOSTING_SSH_KEY_FILE (local).")
    host = os.environ.get("HOSTING_SSH_HOST") or DEFAULT_HOST
    port = os.environ.get("HOSTING_SSH_PORT") or DEFAULT_PORT
    user = os.environ.get("HOSTING_SSH_USER") or DEFAULT_USER
    ssh = ["ssh", "-i", path, "-p", port,
           "-o", "IdentitiesOnly=yes", "-o", "BatchMode=yes", "-o", "ConnectTimeout=30", "-o", "ConnectionAttempts=3",
           "-o", "StrictHostKeyChecking=yes", "-o", f"UserKnownHostsFile={KNOWN_HOSTS}"]
    return ssh, f"{user}@{host}"


def remote(ssh, target, command):
    return subprocess.run([*ssh, target, command], capture_output=True, text=True, timeout=120)


def set_modes(folder):
    """755 for folders, 644 for files, as the web server expects (rsync copies these)."""
    folder.chmod(0o755)
    for f in folder.rglob("*"):
        f.chmod(0o755 if f.is_dir() else 0o644)


def rsync(ssh, target, src, dest, dry_run):
    """Copy the contents of src into dest. Only changed files are sent, each is
    swapped in whole, and nothing on the server is ever deleted."""
    cmd = ["rsync", "-rcz", "-p", "--itemize-changes",
           "-e", shlex.join(ssh)]
    if dry_run:
        cmd.append("--dry-run")
    out = subprocess.run([*cmd, f"{src}/", f"{target}:{dest}/"], capture_output=True, text=True, timeout=900)
    changed = [l for l in out.stdout.splitlines() if l[:2] in ("<f", ">f")]
    for line in changed:
        print(f"    {'would send' if dry_run else 'sent'} {line.split(maxsplit=1)[1]}")
    if out.returncode:
        raise RuntimeError(f"rsync failed ({out.returncode}): {out.stderr.strip()[-500:]}")
    return len(changed)


def list_site(ssh, target, cfg):
    root = cfg["docroot"]
    out = remote(ssh, target, f"cd {shlex.quote(root)} && test -f wp-config.php && pwd && ls -ld {REMOTE_THEME} {REMOTE_MU}")
    print(out.stdout.rstrip() or "    (nothing listed)")
    if out.returncode:
        raise RuntimeError(out.stderr.strip() or f"{root} is not a WordPress folder")


def deploy_site(ssh, target, cfg, theme, mu, dry_run):
    root = cfg["docroot"]
    # Never create a site folder by mistake: WordPress must already be there.
    check = remote(ssh, target, f"test -f {shlex.quote(root)}/wp-config.php")
    if check.returncode:
        raise RuntimeError(check.stderr.strip() or f"{root} is not a WordPress folder")
    # Theme first: a mu-plugin forces 'paisabot' as the active theme, so the theme
    # has to be there before the mu-plugin is.
    n = rsync(ssh, target, theme, f"{root}/{REMOTE_THEME}", dry_run)
    n += rsync(ssh, target, mu, f"{root}/{REMOTE_MU}", dry_run)
    print(f"  {n} file(s) {'would change' if dry_run else 'updated'}")


# ── Main ─────────────────────────────────────────────────────────────────────

def main():
    ap = argparse.ArgumentParser(description="Deploy the paisabot theme over SSH.")
    ap.add_argument("sites", nargs="*", help=f"any of: {', '.join(SITES)} (default: all)")
    mode = ap.add_mutually_exclusive_group()
    mode.add_argument("--list", action="store_true", help="only list the target folders")
    mode.add_argument("--dry-run", action="store_true", help="show what would be sent, send nothing")
    args = ap.parse_args()
    unknown = [s for s in args.sites if s not in SITES]
    if unknown:
        ap.error(f"unknown site(s): {', '.join(unknown)}")

    ssh, target = connect_options()
    failed = []
    with tempfile.TemporaryDirectory(prefix="theme-") as tmp:
        theme = mu = None
        if not args.list:
            theme, mu = build(Path(tmp))
        for key in args.sites or SITES:
            cfg = SITES[key]
            print(f"\n── {cfg['label']}", flush=True)
            try:
                if args.list:
                    list_site(ssh, target, cfg)
                else:
                    deploy_site(ssh, target, cfg, theme, mu, args.dry_run)
            except Exception as e:                   # noqa: BLE001 — one site must not stop the rest
                print(f"  ❌ {e}")
                failed.append(cfg["label"])

    if failed:
        sys.exit(f"\nFailed: {', '.join(failed)}")
    print("\n✅ " + ("Folders listed; nothing was changed." if args.list
                    else "Dry run only; nothing was changed." if args.dry_run
                    else "All requested sites deployed."))


if __name__ == "__main__":
    main()
