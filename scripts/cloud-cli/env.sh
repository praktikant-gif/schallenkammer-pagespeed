# In Bash mit source laden. Keine Zugangsdaten hinterlegen.
export GH_REPO=praktikant-gif/schallenkammer-pagespeed GH_PROMPT_DISABLED=1
export MITTWALD_SSH_USER=ssh-uj28et
export MW_CONFIG_DIR=/workspace/work/cloud-cli/config
export MW_CACHE_DIR=/workspace/work/cloud-cli/cache
export MW_DATA_DIR=/workspace/work/cloud-cli/data
case ":$PATH:" in
  *:/workspace/work/cloud-cli/bin:*) ;;
  *) export PATH="/workspace/work/cloud-cli/bin:$PATH" ;;
esac
