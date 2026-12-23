#!/usr/bin/env bash
# Resolve a Municipio release build tag in a full checkout with tags.
set -euo pipefail
version=${RELEASE_TAG:?Missing Municipio release tag}

if ! [[ "$version" =~ ^v?(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)(-([0-9A-Za-z-]+)(\.[0-9A-Za-z-]+)*)?(\+([0-9A-Za-z-]+)(\.[0-9A-Za-z-]+)*)?$ ]]; then
    echo "Not a semver tag: $version; skipping image"
    exit 0
fi
if [[ "$version" == *-* ]]; then
    prerelease="${version%%+*}"
    prerelease="${prerelease#*-}"
    IFS=. read -ra identifiers <<< "$prerelease"
    for identifier in "${identifiers[@]}"; do
        if [[ "$identifier" =~ ^0[0-9]+$ ]]; then
            echo "Not a semver tag: $version; skipping image"
            exit 0
        fi
    done
fi

release=$(git rev-parse --verify "refs/tags/$version^{commit}")
[[ "$(git show -s --format=%s "$release")" =~ ^Release\ build\ from\ [0-9a-f]{40}$ ]] || {
    echo "Expected a Municipio release build" >&2
    exit 1
}
source_sha=$(git rev-parse "$release^")
git merge-base --is-ancestor "$source_sha" origin/main
git cat-file -e "$source_sha:Styleguide/index.php"
[[ "$(git show "$source_sha:package.json" | jq -r .version)" == "${version#v}" ]] || {
    echo "Tag $version does not match the pre-cleanup version" >&2
    exit 1
}
echo "source=$source_sha" >> "$GITHUB_OUTPUT"
echo "tag=${version//+/_}" >> "$GITHUB_OUTPUT"
