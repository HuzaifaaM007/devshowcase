# { devShowcase }

> A community-driven platform where developers share, discover, and vote on real projects.

![CI](https://github.com/YOUR_USERNAME/devshowcase/actions/workflows/ci.yml/badge.svg)
![Deploy](https://github.com/YOUR_USERNAME/devshowcase/actions/workflows/deploy.yml/badge.svg)

---

## Overview

**devShowcase** is a full-stack web application — think mini Product Hunt for developers. Users can submit projects they've built, browse others' work, upvote their favorites, and leave comments.

### Pages
| Page | Route | Description |
|------|-------|-------------|
| Home / Explore | `/` | Browse all projects with filters, sorting, tag filtering, and search |
| Project Detail | `/projects/:slug` | Full project view with voting, comments, author info |
| Submit | `/submit` | Multi-field form to submit a new project (auth required) |
| Profile | `/u/:username` | Public developer profile with stats and their projects |
| Login / Register | `/login`, `/register` | JWT-based authentication |

---

## Tech Stack

**Frontend**
- React 18 (functional components + hooks)
- React Router v6
- Axios for API calls
- CSS custom properties design system (no UI library)

**Backend**
- PHP 8.2 with OOP class architecture
- Custom Router, Model base class, Auth (JWT), Response helper
- PDO with prepared statements
- PSR-4 autoloading via Composer

**Database**
- MySQL 8 with normalized schema
- 6 tables: users, projects, tags, project_tags, votes, comments

**DevOps**
- GitHub Actions CI: PHPUnit tests + PHP lint + React build
- GitHub Actions CD: Auto-deploy React to GitHub Pages (free, no server needed)

---

## Project Structure

```
devshowcase/
├── .github/
│   └── workflows/
│       ├── ci.yml          # Tests on every push/PR
│       └── deploy.yml      # Auto-deploy React to GitHub Pages
├── backend/
│   ├── api/
│   │   └── index.php       # Entry point — all routes defined here
│   ├── classes/
│   │   ├── Model.php       # Abstract base model (PDO CRUD)
│   │   ├── User.php        # User model + auth helpers
│   │   ├── Project.php     # Projects with tags, search, pagination
│   │   ├── Vote.php        # Vote toggle logic
│   │   ├── Comment.php     # Comment CRUD
│   │   ├── Tag.php         # Tag listing with counts
│   │   ├── Auth.php        # JWT generation & validation
│   │   ├── Router.php      # HTTP router with named params
│   │   └── Response.php    # JSON response helpers
│   └── config/
│       └── Database.php    # Singleton PDO connection
├── frontend/
│   └── src/
│       ├── pages/          # Home, ProjectDetail, Submit, Profile, Login, Register
│       ├── components/     # Navbar, ProjectCard
│       ├── hooks/          # useAuth (AuthContext)
│       └── utils/          # api.js (all axios calls)
├── database/
│   └── schema.sql          # Full MySQL schema with seed data
├── tests/
│   ├── AuthTest.php        # JWT unit tests
│   └── RouterTest.php      # Router unit tests
├── .env.example
├── .htaccess
├── composer.json
└── phpunit.xml
```

---

## GitHub Actions Workflows

### CI (`ci.yml`) — runs on every push & pull request
1. **PHP lint** — checks all `.php` files for syntax errors
2. **PHPUnit** — runs AuthTest and RouterTest
3. **React build** — installs deps, runs tests, builds production bundle

No secrets needed. Runs free on GitHub's servers.

### CD (`deploy.yml`) — runs on push to main
1. Builds React production bundle
2. Deploys to GitHub Pages automatically

Uses `GITHUB_TOKEN` which GitHub provides automatically — no setup needed.

---

## Local Setup

### Prerequisites
- PHP 8.2+, Composer, MySQL 8, Node.js 18+

```bash
# 1. Clone the repo
git clone https://github.com/YOUR_USERNAME/devshowcase.git
cd devshowcase

# 2. Setup database
mysql -u root -p < database/schema.sql

# 3. Configure environment
cp .env.example .env
# Edit .env with your DB credentials

# 4. Install PHP dependencies
composer install

# 5. Start PHP backend
php -S localhost:8000 -t backend/api/

# 6. Start React (new terminal)
cd frontend
npm install
npm start
```

### Running Tests
```bash
vendor/bin/phpunit --testdox
```

---

## Deploying to GitHub Pages

```bash
# 1. Edit frontend/package.json — replace YOUR_USERNAME
"homepage": "https://YOUR_USERNAME.github.io/devshowcase"

# 2. Push to main — GitHub Actions deploys automatically
git push origin main
```

Then go to: repo → Settings → Pages → set source to **gh-pages branch**

Your live site: `https://YOUR_USERNAME.github.io/devshowcase`

---

## License
MIT
