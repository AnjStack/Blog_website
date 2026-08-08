/**
 * BlogSphere CMS - Main Interactive JavaScript Module
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Hide Page Loader
    const loader = document.getElementById('page-loader');
    if (loader) {
        setTimeout(() => {
            loader.style.opacity = '0';
            loader.style.visibility = 'hidden';
        }, 300);
    }

    // 2. Initialize AOS Animations if library exists
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 700,
            once: true,
            offset: 80
        });
    }

    // 3. Dark/Light Mode Switcher with LocalStorage Persistence
    const themeToggleBtn = document.getElementById('theme-toggle');
    const themeIcon = document.getElementById('theme-icon');
    const htmlElem = document.documentElement;

    const savedTheme = localStorage.getItem('blogsphere_theme') || 'light';
    setTheme(savedTheme);

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const currentTheme = htmlElem.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            setTheme(newTheme);
        });
    }

    function setTheme(theme) {
        htmlElem.setAttribute('data-theme', theme);
        htmlElem.setAttribute('data-bs-theme', theme);
        if (document.body) {
            document.body.setAttribute('data-theme', theme);
            document.body.setAttribute('data-bs-theme', theme);
        }
        localStorage.setItem('blogsphere_theme', theme);
        if (themeIcon) {
            if (theme === 'dark') {
                themeIcon.className = 'fas fa-sun text-warning';
            } else {
                themeIcon.className = 'fas fa-moon text-warning';
            }
        }
    }

    // 4. Scroll-To-Top Button Script
    const scrollTopBtn = document.getElementById('scroll-to-top');
    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            scrollTopBtn?.classList.remove('d-none');
            scrollTopBtn?.classList.add('d-flex');
        } else {
            scrollTopBtn?.classList.remove('d-flex');
            scrollTopBtn?.classList.add('d-none');
        }

        // 5. Reading Progress Line
        const progressBar = document.getElementById('reading-progress-bar');
        if (progressBar) {
            const totalHeight = document.documentElement.scrollHeight - window.innerHeight;
            const progress = (window.scrollY / totalHeight) * 100;
            progressBar.style.width = Math.min(100, Math.max(0, progress)) + '%';
        }
    });

    scrollTopBtn?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // 6. Dynamic Table of Contents Generator for Single Blog Page
    const blogContent = document.querySelector('.single-blog-content');
    const tocContainer = document.getElementById('table-of-contents-list');

    if (blogContent && tocContainer) {
        const headings = blogContent.querySelectorAll('h2, h3');
        if (headings.length > 0) {
            const ul = document.createElement('ul');
            ul.className = 'list-unstyled mb-0 d-flex flex-column gap-2';

            headings.forEach((heading, index) => {
                const id = 'heading-' + index;
                heading.setAttribute('id', id);

                const li = document.createElement('li');
                const isSubHeading = heading.tagName.toLowerCase() === 'h3';
                if (isSubHeading) li.style.paddingLeft = '1.25rem';

                const link = document.createElement('a');
                link.href = '#' + id;
                link.className = 'text-decoration-none text-secondary dark-text-muted hover-primary small d-flex align-items-center gap-2';
                link.innerHTML = `<i class="fas fa-chevron-right text-primary opacity-50 fs-6"></i> ${heading.textContent}`;

                li.appendChild(link);
                ul.appendChild(li);
            });

            tocContainer.appendChild(ul);
        } else {
            const tocWrapper = document.getElementById('table-of-contents-box');
            if (tocWrapper) tocWrapper.style.display = 'none';
        }
    }

    const getApiUrl = (endpoint) => (typeof BASE_URL !== 'undefined' ? BASE_URL : '/blog/') + endpoint;

    // 7. AJAX Like Button Handler
    const likeBtn = document.getElementById('btn-like-post');
    if (likeBtn) {
        likeBtn.addEventListener('click', function() {
            const postId = this.getAttribute('data-post-id');
            const countSpan = document.getElementById('like-count');
            
            fetch(getApiUrl('ajax_actions.php?action=like&post_id=' + postId), {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    countSpan.textContent = data.likes_count;
                    if (data.liked) {
                        likeBtn.classList.remove('btn-outline-danger');
                        likeBtn.classList.add('btn-danger');
                    } else {
                        likeBtn.classList.remove('btn-danger');
                        likeBtn.classList.add('btn-outline-danger');
                    }
                }
            })
            .catch(err => console.error('Like error:', err));
        });
    }

    // 8. AJAX Bookmark Button Handler
    const bookmarkBtn = document.getElementById('btn-bookmark-post');
    if (bookmarkBtn) {
        bookmarkBtn.addEventListener('click', function() {
            const postId = this.getAttribute('data-post-id');
            
            fetch(getApiUrl('ajax_actions.php?action=bookmark&post_id=' + postId), {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (data.bookmarked) {
                        bookmarkBtn.classList.remove('btn-outline-primary');
                        bookmarkBtn.classList.add('btn-primary');
                    } else {
                        bookmarkBtn.classList.remove('btn-primary');
                        bookmarkBtn.classList.add('btn-outline-primary');
                    }
                } else if (data.redirect) {
                    window.location.href = data.redirect;
                }
            })
            .catch(err => console.error('Bookmark error:', err));
        });
    }

    // 8b. Remove Bookmark Handler on User Dashboard
    document.querySelectorAll('.btn-remove-bookmark').forEach(btn => {
        btn.addEventListener('click', function() {
            const postId = this.getAttribute('data-post-id');
            const cardCol = this.closest('.col-md-6');

            fetch(getApiUrl('ajax_actions.php?action=bookmark&post_id=' + postId), {
                method: 'GET',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && !data.bookmarked && cardCol) {
                    cardCol.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                    cardCol.style.opacity = '0';
                    cardCol.style.transform = 'scale(0.9)';
                    setTimeout(() => cardCol.remove(), 400);
                }
            })
            .catch(err => console.error('Remove bookmark error:', err));
        });
    });

    // 9. AJAX Newsletter Form Submit Handler
    document.querySelectorAll('.newsletter-ajax-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const emailInput = this.querySelector('input[name="subscriber_email"]');
            const msgDiv = this.parentElement.querySelector('.newsletter-message');
            const formData = new FormData(this);

            fetch(getApiUrl('ajax_actions.php?action=subscribe'), {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (msgDiv) {
                    msgDiv.innerHTML = `<span class="${data.success ? 'text-success' : 'text-danger'} fw-medium">${data.message}</span>`;
                }
                if (data.success && emailInput) {
                    emailInput.value = '';
                }
            })
            .catch(err => console.error('Newsletter error:', err));
        });
    });
});

// Helper Function: Copy Link to Clipboard
function copyToClipboard(text, alertMsg = 'Link copied to clipboard!') {
    navigator.clipboard.writeText(text).then(() => {
        alert(alertMsg);
    }).catch(err => {
        console.error('Failed to copy: ', err);
    });
}
