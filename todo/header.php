<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = isset($_SESSION['user_id']);
?>
<script>
    window.tailwind = window.tailwind || {};
    window.tailwind.config = {
        darkMode: 'class'
    };
</script>
<script src="https://cdn.tailwindcss.com"></script>

<nav class="app-navbar">
    <div class="app-navbar-inner">
        <a href="../index.php" class="app-brand">
            <i class="fas fa-life-ring"></i>
            <span>Life Manager</span>
        </a>
        <div class="app-navbar-actions">
            <button type="button" class="theme-toggle" onclick="toggleDarkMode()" aria-label="Toggle dark mode">
                <i class="fas fa-moon"></i>
                <i class="fas fa-sun"></i>
            </button>
            <?php if ($isLoggedIn): ?>
                <a href="../auth/logout.php" class="app-nav-button app-nav-button-outlined">Logout</a>
            <?php else: ?>
                <a href="../auth/login.php" class="app-nav-button app-nav-button-primary">Login</a>
                <a href="../auth/register.php" class="app-nav-button app-nav-button-secondary">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
    (function () {
        const themeKey = 'theme-preference';

        function applyTheme(theme) {
            const isDark = theme === 'dark';
            document.documentElement.classList.toggle('dark', isDark);
            if (document.body) {
                document.body.classList.toggle('dark', isDark);
            }
        }

        window.toggleDarkMode = function () {
            const isDark = document.documentElement.classList.toggle('dark');
            if (document.body) {
                document.body.classList.toggle('dark', isDark);
            }
            localStorage.setItem(themeKey, isDark ? 'dark' : 'light');
        };

        document.addEventListener('DOMContentLoaded', function () {
            const savedTheme = localStorage.getItem(themeKey);
            if (savedTheme) {
                applyTheme(savedTheme);
                return;
            }
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            applyTheme(prefersDark ? 'dark' : 'light');
        });
    })();
</script>

<style>
    .app-navbar {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 999;
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(18px);
        border-bottom: 1px solid rgba(148, 163, 184, 0.16);
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .dark .app-navbar {
        background: rgba(15, 23, 42, 0.92);
        border-color: rgba(51, 65, 85, 0.4);
    }

    .app-navbar-inner {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0.9rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .app-brand {
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        font-size: 1.25rem;
        font-weight: 700;
        color: #3730a3;
        text-decoration: none;
    }

    .dark .app-brand {
        color: #f8fafc;
    }

    .app-brand i {
        font-size: 1.5rem;
        color: #4f46e5;
    }

    .app-navbar-actions {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .theme-toggle,
    .app-nav-button {
        border: none;
        border-radius: 999px;
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
        line-height: 1;
        cursor: pointer;
        transition: transform 0.2s ease, background-color 0.2s ease, color 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(148, 163, 184, 0.16);
        color: #111827;
        text-decoration: none;
    }

    .theme-toggle:hover,
    .app-nav-button:hover {
        transform: translateY(-1px);
        background: rgba(148, 163, 184, 0.24);
    }

    .dark .theme-toggle,
    .dark .app-nav-button {
        color: #f8fafc;
        background: rgba(148, 163, 184, 0.12);
    }

    .app-nav-button-primary {
        background: #4f46e5;
        color: white;
    }

    .app-nav-button-secondary {
        background: #10b981;
        color: white;
    }

    .app-nav-button-outlined {
        background: transparent;
        border: 1px solid rgba(148, 163, 184, 0.24);
        color: #111827;
    }

    .dark .app-nav-button-outlined {
        color: #f8fafc;
        border-color: rgba(148, 163, 184, 0.28);
    }

    @media (max-width: 768px) {
        .app-navbar-inner {
            flex-direction: column;
            align-items: stretch;
        }

        .app-navbar-actions {
            justify-content: flex-end;
        }
    }
</style>
