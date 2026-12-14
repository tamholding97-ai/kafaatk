
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    const mainContent = document.getElementById('main-content');
    const allFeatureSections = mainContent.querySelectorAll('.feature-section');
    const noResults = document.getElementById('no-results');
    const onThisPageNav = document.getElementById('on-this-page-nav');
    const onThisPageNavResponsive = document.getElementById('on-this-page-nav-responsive');
    const leftNavLinks = document.querySelectorAll('#sidebar .nav-link');
    const breadcrumbList = document.querySelector('.breadcrumb');
    const searchContainer = document.querySelector('#sidebar .search-container');

    // --- Build a dropdown container for search results ---
    const searchResults = document.createElement('div');
    searchResults.id = 'search-results';
    searchResults.setAttribute('role', 'listbox');
    searchContainer.appendChild(searchResults);

    // --- Build search index from sidebar links and headings (h1..h6) ---
    let SEARCH_INDEX = [];

    function normalizeText(s) {
        return (s || '').replace(/\s+/g, ' ').trim();
    }

    function getAnchorForHeading(h) {
        // Prefer heading's own id, else closest ancestor with an id
        if (h.id) return `#${h.id}`;
        const ancestor = h.closest('[id]');
        return ancestor ? `#${ancestor.id}` : '';
    }

    function buildSearchIndex() {
        const items = [];

        // Sidebar links (left navigation)
        leftNavLinks.forEach(a => {
            const text = normalizeText(a.textContent);
            const href = a.getAttribute('href') || '';
            if (!href.startsWith('#')) return; // only in-page anchors
            items.push({ type: 'Sidebar', text, href });
        });

        // All headings inside main content
        const headings = mainContent.querySelectorAll('h1, h2, h3, h4, h5, h6');
        headings.forEach(h => {
            const text = normalizeText(h.textContent);
            const href = getAnchorForHeading(h);
            if (!text || !href) return;
            items.push({ type: 'Heading', text, href, level: h.tagName.toLowerCase() });
        });

        // De-duplicate by text+href
        const uniq = new Map();
        items.forEach(it => {
            const key = `${it.text}|${it.href}`;
            if (!uniq.has(key)) uniq.set(key, it);
        });

        SEARCH_INDEX = Array.from(uniq.values());
    }

    buildSearchIndex();

    // --- Search Functionality (index sidebar items and h1..h6) ---
    function highlightMatch(text, query) {
        if (!query) return text;
        const idx = text.toLowerCase().indexOf(query.toLowerCase());
        if (idx === -1) return text;
        const before = text.slice(0, idx);
        const match = text.slice(idx, idx + query.length);
        const after = text.slice(idx + query.length);
        return `${before}<mark>${match}</mark>${after}`;
    }

    function scoreItem(item, q) {
        const t = item.text.toLowerCase();
        const i = t.indexOf(q);
        if (i === -1) return -1;
        // Basic ranking: earlier match and sidebar priority
        let score = 1000 - i;
        if (item.type === 'Sidebar') score += 200;
        // Prefer shorter labels slightly
        score -= Math.min(t.length, 200) * 0.1;
        return score;
    }

    function renderResults(results, query) {
        if (!query) {
            searchResults.innerHTML = '';
            searchResults.style.display = 'none';
            return;
        }

        if (!results.length) {
            searchResults.innerHTML = '<div class="search-empty">No matches</div>';
            searchResults.style.display = 'block';
            return;
        }

        const ul = document.createElement('ul');
        ul.className = 'list-unstyled mb-0';

        results.slice(0, 20).forEach((r, idx) => {
            const li = document.createElement('li');
            li.className = 'search-result-item';
            li.setAttribute('role', 'option');
            li.setAttribute('data-href', r.href);
            li.setAttribute('data-idx', String(idx));
            li.innerHTML = `
                <a href="${r.href}" class="search-result-link">
                    <span class="badge ${r.type === 'Sidebar' ? 'bg-primary' : 'bg-secondary'} me-2">${r.type}</span>
                    <span class="label">${highlightMatch(r.text, query)}</span>
                </a>`;
            ul.appendChild(li);
        });

        searchResults.innerHTML = '';
        searchResults.appendChild(ul);
        searchResults.style.display = 'block';
    }

    function runSearch(query) {
        const q = query.toLowerCase().trim();
        if (!q) {
            renderResults([], '');
            return;
        }
        const ranked = SEARCH_INDEX
            .map(it => ({ ...it, _score: scoreItem(it, q) }))
            .filter(it => it._score >= 0)
            .sort((a, b) => b._score - a._score);
        renderResults(ranked, q);
    }

    // Debounce input to avoid excessive work
    function debounce(fn, wait = 120) {
        let t;
        return function (...args) {
            clearTimeout(t);
            t = setTimeout(() => fn.apply(this, args), wait);
        };
    }

    const onSearchInput = debounce((event) => {
        const query = event.target.value;
        // Do NOT hide sections; show dropdown results only
        noResults.style.display = 'none';
        runSearch(query);
    }, 120);

    // Attach listeners
    searchInput.addEventListener('keyup', onSearchInput);
    searchInput.addEventListener('input', onSearchInput);

    // Navigate when selecting a search result
    searchResults.addEventListener('click', (e) => {
        const link = e.target.closest('.search-result-link');
        if (!link) return;
        e.preventDefault();
        const href = link.getAttribute('href');
        const target = document.querySelector(href);
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            // collapse the dropdown
            searchResults.style.display = 'none';
            // keep the query text but also blur to show content
            searchInput.blur();
        } else {
            // fallback to location change
            location.hash = href;
        }
    });

    // Keyboard navigation for results: ArrowDown/Up + Enter/Escape
    let selectedIndex = -1;
    function updateActiveItem() {
        const items = searchResults.querySelectorAll('.search-result-item');
        items.forEach((el, i) => el.classList.toggle('active', i === selectedIndex));
    }
    searchInput.addEventListener('keydown', (e) => {
        const visible = searchResults.style.display !== 'none' && searchResults.childElementCount > 0;
        if (!visible) return;
        const items = searchResults.querySelectorAll('.search-result-item');
        if (['ArrowDown', 'ArrowUp'].includes(e.key)) {
            e.preventDefault();
            if (e.key === 'ArrowDown') selectedIndex = (selectedIndex + 1) % items.length;
            if (e.key === 'ArrowUp') selectedIndex = (selectedIndex - 1 + items.length) % items.length;
            updateActiveItem();
        } else if (e.key === 'Enter') {
            if (selectedIndex >= 0 && items[selectedIndex]) {
                e.preventDefault();
                const href = items[selectedIndex].getAttribute('data-href');
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    searchResults.style.display = 'none';
                    searchInput.blur();
                } else {
                    location.hash = href;
                }
            }
        } else if (e.key === 'Escape') {
            searchResults.style.display = 'none';
        }
    });

    // Dismiss results on outside click
    document.addEventListener('click', (e) => {
        if (!searchContainer.contains(e.target)) {
            searchResults.style.display = 'none';
        }
    });

    // --- Smooth Scrolling for "On This Page" links ---
    function setupOnThisPageScrolling(navLinks) {
        navLinks.forEach(link => {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    targetElement.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    }

    // --- Main Sidebar Link Clicks with Search Reset ---
    leftNavLinks.forEach(link => {
        link.addEventListener('click', function (e) {
            e.preventDefault();

            // Reset search state if a search has been performed
            if (searchInput.value !== '') {
                searchInput.value = '';
                noResults.style.display = 'none';
                searchResults.style.display = 'none';
                generateOnThisPageLinks();
            }

            // Scroll to target
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                targetElement.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });

    // --- Generate "On This Page" links ---
    function generateOnThisPageLinks() {
        onThisPageNav.innerHTML = '';
        onThisPageNavResponsive.innerHTML = '';
        
        // Get visible sections and their content titles
        const visibleSections = mainContent.querySelectorAll('.feature-section:not([style*="display: none"])');
        
        visibleSections.forEach(section => {
            const sectionId = section.id;
            const sectionTitle = section.querySelector('h2.content-title');
            
            if (sectionId && sectionTitle) {
                // Add main section
                const mainListItem = document.createElement('li');
                mainListItem.className = 'nav-item';
                const mainLink = document.createElement('a');
                mainLink.className = 'nav-link';
                mainLink.href = `#${sectionId}`;
                mainLink.textContent = sectionTitle.textContent;
                mainListItem.appendChild(mainLink);

                onThisPageNav.appendChild(mainListItem.cloneNode(true));
                onThisPageNavResponsive.appendChild(mainListItem.cloneNode(true));
                
                // Add subsections (h3 within content-blocks)
                const subTitles = section.querySelectorAll('.content-block h3');
                subTitles.forEach(subTitle => {
                    const blockId = subTitle.parentElement.id;
                    if (blockId) {
                        const subListItem = document.createElement('li');
                        subListItem.className = 'nav-item';
                        const subLink = document.createElement('a');
                        subLink.className = 'nav-link ps-4'; // Indent subsections
                        subLink.href = `#${blockId}`;
                        subLink.textContent = subTitle.textContent;
                        subListItem.appendChild(subLink);

                        onThisPageNav.appendChild(subListItem.cloneNode(true));
                        onThisPageNavResponsive.appendChild(subListItem.cloneNode(true));
                    }
                });
            }
        });
        
        setupOnThisPageScrolling(onThisPageNav.querySelectorAll('.nav-link'));
        setupOnThisPageScrolling(onThisPageNavResponsive.querySelectorAll('.nav-link'));
    }

    // --- Hotkey for Search ---
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            searchInput.focus();
            // Show results for current text (if any)
            if (searchInput.value.trim()) runSearch(searchInput.value);
        }
    });

    // --- Active link highlighting and breadcrumb update on scroll ---
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            const id = entry.target.getAttribute('id');
            const link = document.querySelector(`#sidebar .nav-link[href="#${id}"]`);

            if (entry.isIntersecting && link) {
                // Update active link in left sidebar
                document.querySelectorAll('#sidebar .nav-link.active').forEach(l => l.classList.remove('active'));
                link.classList.add('active');

                // Update Breadcrumb
                const sectionTitle = link.innerText;
                const navItem = link.closest('.nav-item');
                const groupHeading = navItem.querySelector('.sidebar-heading');
                const groupTitle = groupHeading ? groupHeading.textContent : 'Documentation';

                breadcrumbList.innerHTML = `
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item"><a href="#">${groupTitle}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">${sectionTitle}</li>
                        `;

                // Persist last active section id for refresh restore
                try {
                    sessionStorage.setItem('lastSectionId', id);
                } catch (_) { /* ignore storage errors */ }
            }
        });
    }, { root: mainContent, rootMargin: "-40% 0px -60% 0px" });

    allFeatureSections.forEach(section => {
        observer.observe(section);
    });

    // --- Code Block Header and Copy Functionality ---
    document.querySelectorAll('.code-block-wrapper').forEach(wrapper => {
        const codeElement = wrapper.querySelector('pre > code');
        const language = codeElement.className.replace('language-', '').trim();

        const header = document.createElement('div');
        header.className = 'code-block-header';

        const langSpan = document.createElement('span');
        langSpan.textContent = language;

        const copyBtn = document.createElement('i');
        copyBtn.className = 'bi bi-clipboard copy-btn';
        copyBtn.title = 'Copy to clipboard';

        header.appendChild(langSpan);
        header.appendChild(copyBtn);
        wrapper.insertBefore(header, wrapper.firstChild);

        copyBtn.addEventListener('click', () => {
            const textArea = document.createElement('textarea');
            textArea.value = codeElement.textContent;
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand('copy');
                copyBtn.className = 'bi bi-check-lg copy-btn';
                copyBtn.style.color = 'green';
                setTimeout(() => {
                    copyBtn.className = 'bi bi-clipboard copy-btn';
                    copyBtn.style.color = '';
                }, 2000);
            } catch (err) {
                console.error('Failed to copy text: ', err);
            }
            document.body.removeChild(textArea);
        });
    });

    // --- Initial Setup ---
    generateOnThisPageLinks();

    // --- Persist and restore scroll position across refresh ---
    // Save scroll position (throttled via rAF)
    let saveScrollScheduled = false;
    function scheduleSaveScroll() {
        if (saveScrollScheduled) return;
        saveScrollScheduled = true;
        requestAnimationFrame(() => {
            try {
                sessionStorage.setItem('lastScrollTop', String(mainContent.scrollTop));
            } catch (_) { /* ignore storage errors */ }
            saveScrollScheduled = false;
        });
    }
    mainContent.addEventListener('scroll', scheduleSaveScroll, { passive: true });

    // Restore last position or section
    function restoreScrollPosition() {
        let restored = false;
        try {
            const lastSectionId = sessionStorage.getItem('lastSectionId');
            if (lastSectionId) {
                const el = document.getElementById(lastSectionId);
                if (el) {
                    // Use instant jump inside the scrollable main content
                    el.scrollIntoView({ behavior: 'auto', block: 'start' });
                    restored = true;
                }
            }
            if (!restored) {
                const lastScrollTop = parseInt(sessionStorage.getItem('lastScrollTop') || '0', 10);
                if (!isNaN(lastScrollTop) && lastScrollTop > 0) {
                    mainContent.scrollTop = lastScrollTop;
                    restored = true;
                }
            }
        } catch (_) { /* ignore storage errors */ }
        return restored;
    }

    // Defer restore until layout paints
    // Try a couple of frames to ensure sizes are ready
    let attempts = 0;
    function tryRestore() {
        if (attempts++ > 3) return; // avoid infinite loops
        const ok = restoreScrollPosition();
        if (!ok) requestAnimationFrame(tryRestore);
    }
    requestAnimationFrame(tryRestore);

    // Image Popup with Zoom/Pan
    const modal = document.getElementById("imageModal");
    const modalImg = document.getElementById("modalImage");
    const imgs = document.querySelectorAll(".screenshot-img");
    const closeBtn = document.querySelector(".close");

    // Create controls
    const controls = document.createElement('div');
    controls.className = 'image-modal-controls';
    controls.innerHTML = `
        <button class="zoom-btn" data-action="out" title="Zoom out">−</button>
        <button class="zoom-btn" data-action="reset" title="Reset">⤾</button>
        <button class="zoom-btn" data-action="in" title="Zoom in">+</button>
    `;
    modal.appendChild(controls);

    let scale = 1;
    let translateX = 0;
    let translateY = 0;
    let isDragging = false;
    let startX = 0;
    let startY = 0;

    function applyTransform() {
        modalImg.style.transform = `translate(${translateX}px, ${translateY}px) scale(${scale})`;
    }

    function resetTransform() {
        scale = 1;
        translateX = 0;
        translateY = 0;
        applyTransform();
    }

    imgs.forEach(img => {
        img.addEventListener("click", function () {
            modal.style.display = "block";
            modalImg.src = this.src;
            resetTransform();
        });
    });

    closeBtn.onclick = function () {
        modal.style.display = "none";
    };

    modal.onclick = function (e) {
        if (e.target === modal) {
            modal.style.display = "none";
        }
    };

    // Zoom buttons
    controls.addEventListener('click', (e) => {
        const btn = e.target.closest('.zoom-btn');
        if (!btn) return;
        const action = btn.getAttribute('data-action');
        if (action === 'in') {
            scale = Math.min(scale + 0.2, 5);
        } else if (action === 'out') {
            scale = Math.max(scale - 0.2, 0.2);
            // prevent drifting when zooming out
            translateX *= Math.min(scale / (scale + 0.2), 1);
            translateY *= Math.min(scale / (scale + 0.2), 1);
        } else if (action === 'reset') {
            resetTransform();
            return;
        }
        applyTransform();
    });

    // Wheel zoom
    modalImg.addEventListener('wheel', (e) => {
        e.preventDefault();
        const delta = Math.sign(e.deltaY);
        const prevScale = scale;
        scale = delta > 0 ? Math.max(scale - 0.1, 0.2) : Math.min(scale + 0.1, 5);
        // Optional: keep cursor-centered zoom by adjusting translate
        const rect = modalImg.getBoundingClientRect();
        const cx = e.clientX - rect.left - rect.width / 2;
        const cy = e.clientY - rect.top - rect.height / 2;
        const factor = scale / prevScale - 1;
        translateX -= cx * factor;
        translateY -= cy * factor;
        applyTransform();
    }, { passive: false });

    // Drag to pan
    modalImg.addEventListener('mousedown', (e) => {
        if (scale <= 1) return; // panning only when zoomed
        isDragging = true;
        modalImg.classList.add('grabbing');
        startX = e.clientX - translateX;
        startY = e.clientY - translateY;
        e.preventDefault();
    });

    window.addEventListener('mousemove', (e) => {
        if (!isDragging) return;
        translateX = e.clientX - startX;
        translateY = e.clientY - startY;
        applyTransform();
    });

    window.addEventListener('mouseup', () => {
        isDragging = false;
        modalImg.classList.remove('grabbing');
    });

    // --- Ensure window-header has window-buttons ---
    document.querySelectorAll('.window-header').forEach(header => {
        const hasButtons = header.querySelector('.window-buttons');
        if (!hasButtons) {
            const buttons = document.createElement('div');
            buttons.className = 'window-buttons';
            buttons.innerHTML = '<span class="red"></span><span class="yellow"></span><span class="green"></span>';
            header.insertBefore(buttons, header.firstChild);
        }
    });

    // --- Initialize "On This Page" navigation ---
    generateOnThisPageLinks();

    // --- Restore scroll position and section on page refresh ---
    requestAnimationFrame(() => {
        const lastSectionId = sessionStorage.getItem('lastSectionId');
        const lastScrollTop = parseInt(sessionStorage.getItem('lastScrollTop'), 10);
        
        if (lastSectionId) {
            const section = document.getElementById(lastSectionId);
            if (section) {
                section.scrollIntoView({ behavior: 'instant' });
                return;
            }
        }
        
        if (lastScrollTop) {
            mainContent.scrollTop = lastScrollTop;
        }
    });

    // --- Throttled scroll position saving ---
    let scrollTimeout;
    mainContent.addEventListener('scroll', () => {
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => {
            try {
                sessionStorage.setItem('lastScrollTop', mainContent.scrollTop);
            } catch (_) { /* ignore storage errors */ }
        }, 100);
    });

});