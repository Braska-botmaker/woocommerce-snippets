#!/usr/bin/env python3
"""Check and build the snippet packages defined in packages.json.

    python3 tools/build_packages.py --check            # validate only (used by CI)
    python3 tools/build_packages.py --out dist          # validate and build

For every package, the build writes to the output folder:

    <slug>.code-snippets.json   all snippets of the package in one Code Snippets
                                import file (imported as inactive)
    <slug>.zip                  the package's snippet folders (PHP, JSON,
                                README) plus LICENSE and a package README

plus `all-snippets.code-snippets.json` and `all-snippets.zip` with everything.

Checks: every snippet folder is in exactly one package, every listed folder
exists, each folder has one .php and one .code-snippets.json file, and the
JSON's code matches the PHP file (without `<?php` and the ABSPATH guard).
Standard library only.
"""

import argparse
import json
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
GUARD = "defined( 'ABSPATH' ) || exit;"
REPO_URL = "https://github.com/Braska-botmaker/woocommerce-snippets"


def load_packages():
    with open(ROOT / "packages.json", encoding="utf-8") as handle:
        return json.load(handle)["packages"]


def snippet_folders():
    """Top-level folders that contain a snippet (a .code-snippets.json file)."""
    return sorted(
        path.name
        for path in ROOT.iterdir()
        if path.is_dir() and not path.name.startswith(".") and any(path.glob("*.code-snippets.json"))
    )


def php_to_code(php):
    """The Code Snippets `code` value for a .php file's content."""
    code = php.replace("\r\n", "\n")
    if code.startswith("<?php\n"):
        code = code[len("<?php\n"):]
    code = code.replace("\n" + GUARD + "\n", "", 1)
    return code.strip("\n")


def check(packages):
    errors = []
    seen = {}

    slugs = [package.get("slug", "") for package in packages]
    if len(set(slugs)) != len(slugs) or "" in slugs or "all-snippets" in slugs:
        errors.append("packages.json: package slugs must be unique, non-empty and not 'all-snippets'")

    for package in packages:
        for folder in package.get("snippets", []):
            if folder in seen:
                errors.append(f"'{folder}' is in both '{seen[folder]}' and '{package['slug']}'")
            seen[folder] = package["slug"]

    folders = snippet_folders()
    for folder in folders:
        if folder not in seen:
            errors.append(f"'{folder}' is not in any package in packages.json")
    for folder in seen:
        if folder not in folders:
            errors.append(f"packages.json lists '{folder}', but there is no such snippet folder")

    for folder in folders:
        path = ROOT / folder
        php_files = list(path.glob("*.php"))
        json_files = list(path.glob("*.code-snippets.json"))
        if len(php_files) != 1 or len(json_files) != 1:
            errors.append(f"'{folder}': expected exactly one .php and one .code-snippets.json file")
            continue
        if not (path / "README.md").is_file():
            errors.append(f"'{folder}': README.md is missing")
        try:
            data = json.loads(json_files[0].read_text(encoding="utf-8"))
            snippets = data["snippets"]
        except (ValueError, KeyError) as error:
            errors.append(f"'{folder}': invalid {json_files[0].name}: {error}")
            continue
        if len(snippets) != 1:
            errors.append(f"'{folder}': {json_files[0].name} must contain exactly one snippet")
            continue
        expected = php_to_code(php_files[0].read_text(encoding="utf-8"))
        actual = snippets[0].get("code", "").replace("\r\n", "\n").strip("\n")
        if expected != actual:
            errors.append(f"'{folder}': the code in {json_files[0].name} doesn't match {php_files[0].name}")

    return errors


def snippet_entry(folder):
    json_file = next((ROOT / folder).glob("*.code-snippets.json"))
    snippet = dict(json.loads(json_file.read_text(encoding="utf-8"))["snippets"][0])
    snippet["active"] = False  # Never run anything straight after an import.
    return snippet


def package_readme(package, version):
    lines = [
        f"# {package['name']}",
        "",
        package["description"],
        "",
        f"Version {version}. Source: {REPO_URL}",
        "",
        "## Snippets",
        "",
    ]
    for folder in package["snippets"]:
        lines.append(f"- {folder} (see `{folder}/README.md`)")
    lines += [
        "",
        "## Installation",
        "",
        f"- **Code Snippets plugin:** Snippets → Import, upload `{package['slug']}.code-snippets.json`. "
        "All snippets are imported **inactive**; read each one's README, configure it, then activate "
        "only the ones you need.",
        "- **Plain PHP:** copy the `.php` file of each snippet you need into your child theme's "
        "`functions.php` or a site-specific plugin.",
        "",
    ]
    return "\n".join(lines)


def build(packages, out, version):
    out.mkdir(parents=True, exist_ok=True)
    everything = {
        "slug": "all-snippets",
        "name": "All snippets",
        "description": "Every snippet in the library.",
        "snippets": [folder for package in packages for folder in package["snippets"]],
    }

    for package in packages + [everything]:
        export = {
            "generator": "woocommerce-snippets build_packages.py",
            "date_created": version,
            "snippets": [snippet_entry(folder) for folder in package["snippets"]],
        }
        (out / f"{package['slug']}.code-snippets.json").write_text(
            json.dumps(export, indent=4, ensure_ascii=True) + "\n", encoding="utf-8", newline="\n"
        )

        with zipfile.ZipFile(out / f"{package['slug']}.zip", "w", zipfile.ZIP_DEFLATED) as archive:
            base = package["slug"]
            archive.writestr(f"{base}/README.md", package_readme(package, version))
            archive.write(ROOT / "LICENSE", f"{base}/LICENSE")
            for folder in package["snippets"]:
                for file in sorted((ROOT / folder).iterdir()):
                    if file.is_file():
                        archive.write(file, f"{base}/{folder}/{file.name}")

        print(f"built {package['slug']} ({len(package['snippets'])} snippets)")


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("--check", action="store_true", help="only validate, don't build")
    parser.add_argument("--out", default="dist", help="output folder (default: dist)")
    parser.add_argument("--version", default="dev", help="version written into the package READMEs")
    args = parser.parse_args()

    packages = load_packages()
    errors = check(packages)
    for error in errors:
        print(f"error: {error}", file=sys.stderr)
    if errors:
        return 1

    print(f"ok: {len(snippet_folders())} snippets in {len(packages)} packages")
    if not args.check:
        build(packages, (ROOT / args.out).resolve(), args.version)
    return 0


if __name__ == "__main__":
    sys.exit(main())
