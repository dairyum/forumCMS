/* NexusForum CMS - progressive enhancement (ES6+, no dependencies) */
(function () {
    'use strict';

    const Nexus = {
        csrf: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        loginUrl: document.body.dataset.loginUrl || '/login',
        theme: {
            stored() {
                return localStorage.getItem('nexus-mode') || 'auto';
            },
            resolved(mode) {
                if (mode === 'light' || mode === 'dark') return mode;
                if (window.matchMedia('(prefers-color-scheme: dark)').matches) return 'dark';
                const themeId = document.documentElement.dataset.themeId || '';
                const def = document.documentElement.dataset.defaultMode || 'light';
                return themeId === 'modern-dark' && def === 'dark' ? 'dark' : 'light';
            },
            apply(mode) {
                document.documentElement.dataset.theme = this.resolved(mode);
                document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
                    button.setAttribute('aria-label', mode === 'dark' ? 'Modo claro' : 'Modo oscuro');
                    button.title = mode === 'auto' ? 'Auto' : (mode === 'dark' ? 'Modo oscuro' : 'Modo claro');
                    button.dataset.mode = mode;
                });
                document.querySelectorAll('[data-mode-label]').forEach((el) => {
                    el.textContent = mode;
                });
            },
            set(mode) {
                localStorage.setItem('nexus-mode', mode);
                this.apply(mode);
            },
            toggle() {
                const current = this.stored();
                const next = current === 'auto' ? 'light' : (current === 'light' ? 'dark' : 'auto');
                this.set(next);
                Nexus.toast('theme', next);
            }
        },

        toast(type, message) {
            const stack = document.querySelector('.toast-stack');
            if (!stack) return;
            const toast = document.createElement('div');
            toast.className = 'toast ' + (type || 'status');
            toast.setAttribute('role', 'status');
            const text = document.createElement('span');
            text.textContent = message;
            const close = document.createElement('button');
            close.type = 'button';
            close.setAttribute('aria-label', 'Cerrar');
            close.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
            close.addEventListener('click', () => toast.remove());
            toast.append(text, close);
            stack.append(toast);
            setTimeout(() => toast.remove(), 4500);
        },

        async fetchJSON(url, options = {}) {
            const controller = new AbortController();
            const headers = Object.assign({
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }, options.headers || {});
            const init = Object.assign({ credentials: 'same-origin', signal: controller.signal }, options, { headers });
            if ((init.method || 'GET').toUpperCase() !== 'GET') {
                headers['X-CSRF-TOKEN'] = Nexus.csrf;
            }
            const response = await fetch(url, init);
            let data = {};
            try { data = await response.json(); } catch (e) { data = {}; }
            if (response.status === 401) {
                window.location.href = Nexus.loginUrl;
                throw new Error('unauthenticated');
            }
            if (!response.ok) {
                const error = new Error(data.message || data.error || 'Request failed');
                error.response = data;
                error.status = response.status;
                throw error;
            }
            return data;
        }
    };

    window.Nexus = Nexus;

    function ready(fn) {
        if (document.readyState !== 'loading') fn();
        else document.addEventListener('DOMContentLoaded', fn);
    }

    ready(function () {
        Nexus.theme.apply(Nexus.theme.stored());

        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.addEventListener('click', () => Nexus.theme.toggle());
        });

        // Header menus
        const mobileToggle = document.querySelector('[data-mobile-toggle]');
        const mobileNav = document.getElementById('mobile-nav');
        if (mobileToggle && mobileNav) {
            mobileToggle.addEventListener('click', () => {
                const open = mobileNav.classList.toggle('open');
                mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        document.querySelectorAll('[data-user-menu]').forEach((trigger) => {
            const menu = trigger.parentElement?.querySelector('.user-dropdown');
            if (!menu) return;
            trigger.addEventListener('click', (event) => {
                event.stopPropagation();
                const open = menu.classList.toggle('open');
                trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            document.addEventListener('click', (event) => {
                if (!menu.contains(event.target) && event.target !== trigger) {
                    menu.classList.remove('open');
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    menu.classList.remove('open');
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });
        });

        // Community shell sidebar
        const communityToggle = document.querySelector('[data-community-toggle]');
        const communitySidebar = document.getElementById('community-sidebar');

        if (communityToggle && communitySidebar) {
            communityToggle.addEventListener('click', (event) => {
                event.stopPropagation();
                const open = communitySidebar.classList.toggle('open');
                communityToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            document.addEventListener('click', (event) => {
                if (window.innerWidth <= 900 && communitySidebar.classList.contains('open')
                    && !communitySidebar.contains(event.target) && event.target !== communityToggle) {
                    communitySidebar.classList.remove('open');
                    communityToggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        // Generic modals
        const closeModal = (modal) => {
            if (!modal) return;
            modal.hidden = true;
            document.body.classList.remove('modal-open');
        };

        document.querySelectorAll('[data-modal-open]').forEach((button) => {
            button.addEventListener('click', () => {
                const modal = document.getElementById(button.dataset.modalOpen);
                if (!modal) return;
                modal.hidden = false;
                document.body.classList.add('modal-open');
                const focusable = modal.querySelector('a, button, input, textarea, select');
                if (focusable) focusable.focus();
            });
        });

        document.querySelectorAll('[data-modal-close]').forEach((button) => {
            button.addEventListener('click', () => closeModal(button.closest('.community-modal')));
        });

        document.querySelectorAll('.community-modal').forEach((modal) => {
            modal.addEventListener('click', (event) => {
                if (event.target === modal) closeModal(modal);
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.querySelectorAll('.community-modal:not([hidden])').forEach(closeModal);
                if (communitySidebar) {
                    communitySidebar.classList.remove('open');
                    communityToggle?.setAttribute('aria-expanded', 'false');
                }
            }
        });

        // Admin mobile sidebar
        document.querySelectorAll('[data-admin-mobile]').forEach((button) => {
            button.addEventListener('click', () => {
                document.querySelector('.admin-sidebar')?.classList.toggle('open');
            });
        });

        // Dismiss toasts
        document.querySelectorAll('.toast').forEach((toast) => {
            setTimeout(() => toast.remove(), 5000);
            toast.querySelector('button')?.addEventListener('click', () => toast.remove());
        });

        // Confirm destructive actions
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
                    event.preventDefault();
                }
            });
        });

        // Auto submit selects
        document.querySelectorAll('[data-auto-submit]').forEach((select) => {
            select.addEventListener('change', () => select.form?.submit());
        });

        // Password visibility
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = button.closest('.password-wrap')?.querySelector('input');
                if (!input) return;
                input.type = input.type === 'password' ? 'text' : 'password';
                button.setAttribute('aria-pressed', input.type === 'text' ? 'true' : 'false');
            });
        });

        // Copy buttons
        document.querySelectorAll('[data-copy]').forEach((button) => {
            button.addEventListener('click', async () => {
                const value = button.dataset.copy || window.location.href;
                try {
                    await navigator.clipboard.writeText(value);
                    Nexus.toast('success', button.dataset.copyMessage || 'Copied');
                } catch (e) {
                    window.prompt('Copy:', value);
                }
            });
        });

        // Web Share API with clipboard fallback
        document.querySelectorAll('[data-share]').forEach((button) => {
            button.addEventListener('click', async () => {
                const url = button.dataset.share || window.location.href;
                const title = button.dataset.shareTitle || document.title;
                if (navigator.share) {
                    try { await navigator.share({ title: title, url: url }); } catch (e) {}
                } else {
                    try {
                        await navigator.clipboard.writeText(url);
                        Nexus.toast('success', button.dataset.copyMessage || 'Copied');
                    } catch (e) {
                        window.prompt('Copy:', url);
                    }
                }
            });
        });

        // File inputs
        document.querySelectorAll('[data-file-input]').forEach((input) => {
            const label = document.querySelector('[data-file-name="' + input.id + '"]');
            if (!label) return;
            input.addEventListener('change', () => {
                label.textContent = input.files && input.files.length
                    ? Array.from(input.files).map((f) => f.name).join(', ')
                    : '';
            });
        });

        // Reactions
        document.querySelectorAll('[data-reaction-action]').forEach((button) => {
            button.addEventListener('click', async (event) => {
                event.preventDefault();
                if (button.disabled) return;
                button.disabled = true;
                try {
                    const data = await Nexus.fetchJSON(button.dataset.reactionAction, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'reaction=' + encodeURIComponent(button.dataset.reactionSlug || 'like')
                    });
                    const postId = button.dataset.reactionPost;
                    document.querySelectorAll('[data-reaction-post="' + postId + '"]').forEach((el) => {
                        el.classList.toggle('active', data.active === el.dataset.reactionSlug);
                    });
                    document.querySelectorAll('[data-reaction-total="' + postId + '"]').forEach((el) => {
                        el.textContent = data.total;
                    });
                    button.closest('details')?.removeAttribute('open');
                } catch (error) {
                    Nexus.toast('error', error.message || 'Error');
                } finally {
                    button.disabled = false;
                }
            });
        });

        initEditors();

        // Poll creation field visibility
        document.querySelectorAll('[data-poll-toggle]').forEach((checkbox) => {
            const fields = document.querySelector('[data-poll-fields]');
            if (!fields) return;
            const sync = () => { fields.hidden = !checkbox.checked; };
            checkbox.addEventListener('change', sync);
            sync();
        });
    });

    function initEditors() {
        document.querySelectorAll('[data-editor]').forEach((area) => {
            const shell = area.closest('.editor-shell');
            const textarea = shell?.querySelector('.js-editor-textarea');
            const form = area.closest('form');
            if (!shell || !textarea || !form) return;

            textarea.classList.add('hidden');
            area.hidden = false;
            area.innerHTML = textarea.value || '';

            const sync = () => { textarea.value = area.innerHTML.trim(); };
            area.addEventListener('input', sync);
            area.addEventListener('blur', sync);

            form.addEventListener('submit', sync);

            shell.querySelectorAll('[data-cmd]').forEach((button) => {
                button.addEventListener('click', () => {
                    const cmd = button.dataset.cmd;
                    area.focus();
                    if (cmd === 'createLink') {
                        const url = window.prompt(button.dataset.prompt || 'URL', 'https://');
                        if (url) document.execCommand('createLink', false, url);
                    } else if (cmd === 'insertImage') {
                        const url = window.prompt(button.dataset.prompt || 'Image URL', 'https://');
                        if (url) document.execCommand('insertImage', false, url);
                    } else if (cmd === 'formatBlock') {
                        document.execCommand('formatBlock', false, '<' + button.dataset.value + '>');
                    } else if (cmd === 'insertCode') {
                        document.execCommand('insertHTML', false, '<pre><code>' + escapeHtml(window.getSelection()?.toString() || '') + '</code></pre><p><br></p>');
                    } else if (cmd === 'insertSpoiler') {
                        document.execCommand('insertHTML', false, '<blockquote class="spoiler"><strong>Spoiler</strong><br>' + escapeHtml(window.getSelection()?.toString() || '') + '</blockquote><p><br></p>');
                    } else if (cmd === 'insertHr') {
                        document.execCommand('insertHorizontalRule', false);
                    } else {
                        document.execCommand(cmd, false, null);
                    }
                    sync();
                });
            });

            const previewButton = shell.querySelector('[data-preview]');
            const preview = shell.querySelector('[data-preview-panel]');

            if (previewButton && preview) {
                previewButton.addEventListener('click', async () => {
                    sync();
                    previewButton.disabled = true;
                    try {
                        const data = await Nexus.fetchJSON(previewButton.dataset.preview, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams({ content: textarea.value, content_format: 'html' }).toString()
                        });
                        preview.innerHTML = data.html || '';
                        preview.classList.add('visible');
                    } catch (error) {
                        Nexus.toast('error', error.message || 'Preview failed');
                    } finally {
                        previewButton.disabled = false;
                    }
                });
            }

            // Quote insertion
            document.querySelectorAll('[data-quote]').forEach((button) => {
                button.addEventListener('click', () => {
                    const postId = button.dataset.quote;
                    const post = document.getElementById('post-' + postId);
                    const content = post?.querySelector('.post-content');
                    const author = post?.dataset.author || 'User';
                    if (!content) return;
                    const quote = '<blockquote><strong>' + escapeHtml(author) + '</strong><br>' +
                        escapeHtml(content.innerText.trim().replace(/\n{2,}/g, '\n')) + '</blockquote><p><br></p>';
                    area.insertAdjacentHTML('beforeend', quote);
                    area.focus();
                    sync();
                    area.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    const replyBox = document.getElementById('reply');
                    if (replyBox) replyBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });

            // Autosave
            const key = form.dataset.autosaveKey;
            if (key) {
                const storageKey = 'nexus-draft:' + key;
                const saved = localStorage.getItem(storageKey);
                if (saved && saved.length > 20 && !area.innerHTML.trim()) {
                    if (window.confirm('Hay un borrador guardado. ¿Restaurarlo?')) {
                        area.innerHTML = saved;
                        sync();
                    } else {
                        localStorage.removeItem(storageKey);
                    }
                }
                let timer = null;
                area.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(() => {
                        localStorage.setItem(storageKey, area.innerHTML);
                    }, 1500);
                });
                form.addEventListener('submit', () => localStorage.removeItem(storageKey));
            }
        });
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
    }
})();
