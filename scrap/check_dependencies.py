#!/usr/bin/env python3
"""Script pour vérifier si toutes les dépendances du projet sont dans requirements.txt"""

import re
import ast
from pathlib import Path
from typing import Set

# Packages standards Python (ne pas inclure)
STDLIB_MODULES = {
    '__future__', 'abc', 'aifc', 'argparse', 'array', 'ast', 'asyncio', 'atexit',
    'base64', 'bdb', 'binascii', 'binhex', 'bisect', 'builtins', 'bz2', 'calendar',
    'cmd', 'code', 'codecs', 'codeop', 'collections', 'colorsys', 'compileall',
    'concurrent', 'configparser', 'contextlib', 'copy', 'copyreg', 'csv', 'ctypes',
    'dataclasses', 'datetime', 'dbm', 'decimal', 'difflib', 'dis', 'distutils',
    'doctest', 'dummy_threading', 'email', 'encodings', 'ensurepip', 'enum',
    'errno', 'faulthandler', 'fcntl', 'filecmp', 'fileinput', 'fnmatch', 'fractions',
    'ftplib', 'functools', 'gc', 'getopt', 'getpass', 'gettext', 'glob', 'grp',
    'gzip', 'hashlib', 'heapq', 'hmac', 'html', 'http', 'idlelib', 'imaplib',
    'importlib', 'inspect', 'io', 'ipaddress', 'itertools', 'json', 'keyword',
    'lib2to3', 'linecache', 'locale', 'logging', 'lzma', 'macpath', 'mailbox',
    'mailcap', 'marshal', 'math', 'mimetypes', 'mmap', 'modulefinder', 'msilib',
    'multiprocessing', 'netrc', 'nis', 'nntplib', 'ntpath', 'nturl2path', 'numbers',
    'operator', 'optparse', 'os', 'ossaudiodev', 'parser', 'pathlib', 'pdb',
    'pickle', 'pickletools', 'pipes', 'pkgutil', 'platform', 'plistlib', 'poplib',
    'posix', 'posixpath', 'pprint', 'profile', 'pstats', 'pty', 'pwd', 'py_compile',
    'pyclbr', 'pydoc', 'queue', 'quopri', 'random', 're', 'readline', 'reprlib',
    'resource', 'rlcompleter', 'runpy', 'sched', 'secrets', 'select', 'selectors',
    'shelve', 'shlex', 'shutil', 'signal', 'site', 'smtplib', 'sndhdr', 'socket',
    'socketserver', 'spwd', 'sqlite3', 'sre', 'sre_compile', 'sre_constants',
    'sre_parse', 'ssl', 'stat', 'statistics', 'string', 'stringprep', 'struct',
    'subprocess', 'sunau', 'symbol', 'symtable', 'sys', 'sysconfig', 'syslog',
    'tabnanny', 'tarfile', 'telnetlib', 'tempfile', 'termios', 'test', 'textwrap',
    'threading', 'time', 'timeit', 'tkinter', 'token', 'tokenize', 'trace',
    'traceback', 'tracemalloc', 'tty', 'turtle', 'turtledemo', 'types', 'typing',
    'unicodedata', 'unittest', 'urllib', 'uu', 'uuid', 'venv', 'warnings', 'wave',
    'weakref', 'webbrowser', 'winreg', 'winsound', 'wsgiref', 'xdrlib', 'xml',
    'xmlrpc', 'zipapp', 'zipfile', 'zipimport', 'zlib'
}

def extract_imports_from_file(file_path: Path) -> Set[str]:
    """Extrait tous les imports d'un fichier Python"""
    imports = set()
    try:
        with open(file_path, 'r', encoding='utf-8') as f:
            content = f.read()
        
        tree = ast.parse(content, filename=str(file_path))
        
        for node in ast.walk(tree):
            if isinstance(node, ast.Import):
                for alias in node.names:
                    module = alias.name.split('.')[0]
                    imports.add(module)
            elif isinstance(node, ast.ImportFrom):
                if node.module:
                    module = node.module.split('.')[0]
                    imports.add(module)
    except Exception as e:
        print(f"Erreur lors de l'analyse de {file_path}: {e}")
    
    return imports

def get_all_imports(project_dir: Path) -> Set[str]:
    """Récupère tous les imports de tous les fichiers Python du projet"""
    all_imports = set()
    
    for py_file in project_dir.rglob('*.py'):
        # Ignorer les fichiers dans __pycache__ et .venv
        if '__pycache__' in str(py_file) or '.venv' in str(py_file):
            continue
        imports = extract_imports_from_file(py_file)
        all_imports.update(imports)
    
    return all_imports

def read_requirements(requirements_file: Path) -> Set[str]:
    """Lit les packages depuis requirements.txt"""
    packages = set()
    if not requirements_file.exists():
        return packages
    
    with open(requirements_file, 'r', encoding='utf-8') as f:
        for line in f:
            line = line.strip()
            if not line or line.startswith('#'):
                continue
            # Extraire le nom du package (avant ==, >=, <=, etc.)
            match = re.match(r'^([a-zA-Z0-9_-]+)', line)
            if match:
                package_name = match.group(1)
                packages.add(package_name)
    
    return packages

def normalize_package_name(module_name: str) -> str:
    """Normalise le nom du module vers le nom du package PyPI"""
    # Mapping des modules vers les packages PyPI
    mapping = {
        'bs4': 'beautifulsoup4',
        'pil': 'Pillow',
        'PIL': 'Pillow',
        'fitz': 'PyMuPDF',
        'slugify': 'python-slugify',
        'multipart': 'python-multipart',
        'pydantic_settings': 'pydantic-settings',
        'sqlalchemy': 'SQLAlchemy',
    }
    return mapping.get(module_name, mapping.get(module_name.lower(), module_name))

def main():
    project_dir = Path('.')
    requirements_file = project_dir / 'requirements.txt'
    
    print("Analyse des imports du projet...")
    all_imports = get_all_imports(project_dir)
    
    # Filtrer les modules standards
    external_imports = {imp for imp in all_imports if imp not in STDLIB_MODULES and not imp.startswith('app')}
    
    print(f"\nModules externes trouves dans le code:")
    for imp in sorted(external_imports):
        print(f"  - {imp}")
    
    print(f"\nLecture de {requirements_file}...")
    requirements = read_requirements(requirements_file)
    
    print(f"\nPackages dans requirements.txt:")
    for pkg in sorted(requirements):
        print(f"  - {pkg}")
    
    # Convertir les imports en noms de packages PyPI pour la comparaison
    imports_as_packages = {normalize_package_name(imp) for imp in external_imports}
    
    # Normaliser en minuscules pour la comparaison
    normalized_imports = {pkg.lower() for pkg in imports_as_packages}
    normalized_requirements = {pkg.lower() for pkg in requirements}
    
    # Trouver les manquants
    missing = normalized_imports - normalized_requirements
    
    print(f"\nPackages manquants dans requirements.txt:")
    if missing:
        # Convertir les noms normalisés en noms de packages réels
        missing_packages = set()
        for norm_name in missing:
            # Trouver le nom original du package
            for orig_imp in external_imports:
                if normalize_package_name(orig_imp).lower() == norm_name:
                    missing_packages.add(normalize_package_name(orig_imp))
                    break
        for pkg in sorted(missing_packages):
            print(f"  - {pkg}")
    else:
        print("  OK: Aucun package manquant!")
    
    # Trouver les packages inutilisés (optionnel)
    unused = normalized_requirements - normalized_imports
    
    # Dépendances indirectes ou utilisées via CLI (ne pas signaler comme inutilisées)
    indirect_deps = {
        'alembic': 'Utilise pour les migrations de base de donnees (CLI)',
        'lxml': 'Parser pour BeautifulSoup (dependance indirecte)',
        'mysqlclient': 'Driver MySQL pour SQLAlchemy (dependance indirecte)',
        'python-multipart': 'Utilise par FastAPI pour les formulaires multipart',
        'uvicorn': 'Serveur ASGI pour FastAPI (utilise via CLI)',
    }
    
    unused_direct = {pkg for pkg in unused if pkg not in indirect_deps}
    unused_indirect = {pkg for pkg in unused if pkg in indirect_deps}
    
    print(f"\nPackages dans requirements.txt mais non importes directement:")
    if unused_direct:
        for pkg in sorted(unused_direct):
            print(f"  - {pkg} (peut etre supprime si vraiment inutilise)")
    if unused_indirect:
        print(f"\n  Note: Les packages suivants sont des dependances indirectes ou utilisees via CLI:")
        for pkg in sorted(unused_indirect):
            print(f"  - {pkg}: {indirect_deps[pkg]}")
    if not unused_direct and not unused_indirect:
        print("  OK: Tous les packages sont utilises!")
    
    print(f"\nResume:")
    print(f"  - Modules externes trouves: {len(external_imports)}")
    print(f"  - Packages dans requirements.txt: {len(requirements)}")
    print(f"  - Manquants: {len(missing)}")
    print(f"  - Inutilises: {len(unused)}")

if __name__ == '__main__':
    main()

