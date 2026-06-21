
(function () {
	const themeKey = 'alinapp-theme';

	function getTheme() {
		try {
			return localStorage.getItem(themeKey) || 'dark';
		} catch (error) {
			return 'dark';
	}
	}

	function setTheme(theme) {
		const nextTheme = theme === 'light' ? 'light' : 'dark';
		document.body.dataset.theme = nextTheme;
		document.documentElement.dataset.theme = nextTheme;
		document.documentElement.style.colorScheme = nextTheme;

		const toggle = document.querySelector('[data-theme-toggle]');
		if (toggle) {
			toggle.setAttribute('aria-pressed', String(nextTheme === 'light'));
			const label = toggle.querySelector('[data-theme-label]');
			const icon = toggle.querySelector('[data-theme-icon]');
			if (label) label.textContent = nextTheme === 'light' ? 'Светлая тема' : 'Тёмная тема';
			if (icon) icon.textContent = nextTheme === 'light' ? '☀' : '☾';
		}

		try {
			localStorage.setItem(themeKey, nextTheme);
		} catch (error) {

		}
	}

	function initThemeToggle() {
		if (!document.body || document.querySelector('[data-theme-toggle]')) {
			return;
		}

		setTheme(getTheme());

		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'btn theme-toggle-fab';
		button.dataset.themeToggle = 'true';
		button.setAttribute('aria-pressed', String(document.body.dataset.theme === 'light'));
		button.setAttribute('aria-label', 'Переключить светлую и тёмную тему');
		button.innerHTML = '<span class="theme-toggle-icon" data-theme-icon aria-hidden="true">' + (document.body.dataset.theme === 'light' ? '☀' : '☾') + '</span><span data-theme-label>' + (document.body.dataset.theme === 'light' ? 'Светлая тема' : 'Тёмная тема') + '</span>';
		button.addEventListener('click', () => {
			setTheme(document.body.dataset.theme === 'light' ? 'dark' : 'light');
		});
		document.body.appendChild(button);
	}

	function initNav() {
		const nav = document.querySelector('.site-nav');
		if (nav) {
			const onScroll = () => {
				nav.classList.toggle('is-scrolled', window.scrollY > 8);
			};

			onScroll();
			window.addEventListener('scroll', onScroll, { passive: true });
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', () => {
			initThemeToggle();
			initNav();
		});
	} else {
		initThemeToggle();
		initNav();
	}
})();
