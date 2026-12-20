# paisabot-theme

WordPress themes for the Paisabot / AI Vartha network.

| Theme | Sites |
|-------|-------|
| `aivartha` | paisabot.com, qa.paisabot.com |
| `arthanama` | hi.paisabot.com, ml.paisabot.com, tel.paisabot.com |

## Branch → Deploy mapping

| Branch | Deploys to |
|--------|-----------|
| `release/qa` | qa.paisabot.com only |
| `release/production` | paisabot.com + hi, ml, tel, ta, mr, gu, kn, bn, or |

## Workflow

```
feature/my-change
    ↓  PR
release/qa          → GitHub Actions → qa.paisabot.com
    ↓  PR (after QA sign-off)
release/production  → GitHub Actions → all 10 production sites
```

## Local deploy

Needs the private key at `~/.ssh/paisabot_hosting_deploy` (or set `HOSTING_SSH_KEY_FILE`).

```bash
python deploy.py --list           # list every site's target folders, change nothing
python deploy.py --dry-run qa     # show what would be sent, change nothing
python deploy.py qa               # deploy to QA only
python deploy.py hi ml            # deploy to specific sites
python deploy.py                  # deploy everywhere
```

A deploy sends only files that changed and never deletes anything on the server.

## GitHub Secrets required

| Secret | Description |
|--------|-------------|
| `HOSTING_SSH_KEY` | Private key authorised on the Hostinger web hosting account |
| `HOSTING_SSH_HOST`, `HOSTING_SSH_PORT`, `HOSTING_SSH_USER` | From hPanel → Advanced → SSH Access |

`deploy_known_hosts` holds the server's public host key. If Hostinger moves the
account to another server, deploys stop with "Host key verification failed":
check the new details in hPanel, then refresh it with
`ssh-keyscan -t ed25519 -p PORT HOST > deploy_known_hosts`.

`cleanup_themes.py` (a manual tool) still uses FTP.
