.DEFAULT_GOAL := help
.PHONY: help check dry-run deploy-qa deploy-all

help:
	@echo "  make check       List the target folders on the server (changes nothing)"
	@echo "  make dry-run     Show what a deploy would send (changes nothing)"
	@echo "  make deploy-qa   Deploy aivartha to qa.paisabot.com"
	@echo "  make deploy-all  Deploy all sites"

check:
	python3 deploy.py --list

dry-run:
	python3 deploy.py --dry-run

deploy-qa:
	python3 deploy.py qa

deploy-all:
	python3 deploy.py paisabot hi ml tel ta mr gu kn bn or
