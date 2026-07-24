# IMPLEMENTATION_PLAN.md — GitHub Release Preparation

## Goal
Prepare the Karasuno Project Manager plugin for complete release on GitHub, including root documentation, repository hygiene, versioning alignment, license compliance, frontend compilation, and active plugin deployment.

## Planned Steps

1. **Repository Cleanliness & `.gitignore`**:
   - Create root `.gitignore` ignoring `node_modules/`, `vendor/`, `.DS_Store`, build temporary assets, logs, and zip packages.
   - Create `kpm-plugin/karasuno-project-manager/.gitignore` for sub-package specificity.

2. **Open-Source & Release Documentation**:
   - Create root `README.md` (dual English/Persian documentation detailing features, tech stack, architecture, shortcodes `[karasuno_board]`, `[karasuno_dashboard]`, `[karasuno_my_tasks]`, Elementor widgets, installation & setup).
   - Create root `LICENSE` (GNU General Public License v2.0).
   - Create root `CHANGELOG.md` documenting history through v2.3.0.
   - Create root `CONTRIBUTING.md` for developer onboarding and guidelines.

3. **Plugin Metadata & Build Verification**:
   - Update `readme.txt` in `kpm-plugin/karasuno-project-manager/readme.txt`.
   - Run `npm run build` inside `kpm-plugin/karasuno-project-manager/frontend` to produce fresh, optimized production assets.
   - Deploy/sync full compiled codebase to active WordPress plugin directory `C:\wamp64\www\sms\wp-content\plugins\karasuno-project-manager`.

4. **Task Checklist Update**:
   - Update `docs/tasks.md` with GitHub release items while preserving historical tasks (`[x]`).
