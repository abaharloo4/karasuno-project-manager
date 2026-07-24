# Contributing to Karasuno Project Manager

Thank you for considering contributing to Karasuno Project Manager! We welcome contributions from the community to help make project management in WordPress even better.

---

## 1. Development Setup

### Prerequisites
- **PHP**: `>= 7.4` (8.1+ recommended)
- **WordPress**: `>= 6.0`
- **Node.js**: `>= 18.0`
- **Composer**: `>= 2.0`
- **Web Server**: Apache/Nginx (WampServer, LocalWP, or Docker)

### Installation Steps

1. **Clone the Repository**:
   ```bash
   git clone https://github.com/your-username/karasuno-project-manager.git
   cd karasuno-project-manager
   ```

2. **Install PHP Dependencies**:
   ```bash
   cd kpm-plugin/karasuno-project-manager
   composer install
   ```

3. **Install JavaScript Dependencies**:
   ```bash
   npm install
   ```

4. **Start Frontend Development Server**:
   ```bash
   npm run dev
   ```

5. **Build Production Assets**:
   ```bash
   npm run build
   ```

---

## 2. Coding Standards

### PHP Standards
- We follow [WordPress Coding Standards (WPCS)](https://github.com/WordPress/WordPress-Coding-Standards).
- Validate code formatting using PHP CodeSniffer:
  ```bash
  vendor/bin/phpcs
  ```

### JavaScript / TypeScript Standards
- Write modular React components using functional syntax and hooks.
- Use TypeScript for strict type checking.
- Run type check before committing:
  ```bash
  npm run type-check
  ```

---

## 3. Pull Request Guidelines

1. Fork the repository and create a descriptive branch name (`feature/add-kanban-filter` or `fix/task-drawer-render`).
2. Keep pull requests focused on a single change or feature.
3. Ensure all automated linters and builds pass locally (`npm run build` & `vendor/bin/phpcs`).
4. Update `docs/tasks.md` and `CHANGELOG.md` when adding new features or fixing non-trivial bugs.
5. Open a Pull Request targeting the `main` branch with a detailed description of your changes.

---

## 4. Security Vulnerabilities

If you discover a potential security vulnerability in Karasuno Project Manager, please send a report directly to the maintainers rather than opening a public issue.

---

Thank you for contributing! 🚀
