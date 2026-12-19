
#!/bin/bash

# GitHub configuration
GITHUB_USER="NonSavan"

# Ask for token securely
read -rsp "Enter your NEW GitHub token: " GITHUB_TOKEN
echo

# Create temporary authentication script
ASKPASS=$(mktemp)

cat > "$ASKPASS" <<'EOF'
#!/bin/sh
case "$1" in
    *Username*) echo "$GITHUB_USER" ;;
    *Password*) echo "$GITHUB_TOKEN" ;;
    *) exit 1 ;;
esac
EOF

chmod 700 "$ASKPASS"

# Push to GitHub
GIT_ASKPASS="$ASKPASS" \
GIT_TERMINAL_PROMPT=0 \
git push -u origin main

RESULT=$?

# Cleanup
rm -f "$ASKPASS"
unset GITHUB_TOKEN

if [ "$RESULT" -eq 0 ]; then
    echo "Successfully pushed to GitHub!"
else
    echo "Git push failed. Check your token and repository permissions."
fi

exit "$RESULT"
