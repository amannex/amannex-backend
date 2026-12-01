/**
 * Amannex Projects - Advanced Frontend Script
 * Includes:
 * 1. Client-Side Instant Filtering
 * 2. Server-Side AJAX Filtering & Pagination
 * 3. Screenshot Gallery Lightbox
 * Vanilla JS - Zero dependencies
 */

document.addEventListener('DOMContentLoaded', function () {
  /* -------------------------------------------------------------
     1. Project Filtering (AJAX & Client-Side)
  ------------------------------------------------------------- */
  const containers = document.querySelectorAll('.amx-shortcode-container, .amx-projects-container');

  containers.forEach(function (container) {
    const filterNav = container.querySelector('.amx-filter-nav--interactive');
    if (!filterNav) return;

    const filterButtons = filterNav.querySelectorAll('.amx-filter-btn');
    const isAjax = container.getAttribute('data-ajax') === 'true' && window.amannexAjax;

    filterButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        const filterValue = this.getAttribute('data-filter');

        // Update active button state
        filterButtons.forEach(function (b) {
          b.classList.remove('is-active');
          b.setAttribute('aria-selected', 'false');
        });
        this.classList.add('is-active');
        this.setAttribute('aria-selected', 'true');

        if (isAjax) {
          fetchProjectsAjax(container, {
            category: filterValue === '*' ? '' : filterValue,
            page: 1
          });
        } else {
          filterClientSide(container, filterValue);
        }
      });
    });

    // AJAX Pagination click interceptor
    if (isAjax) {
      container.addEventListener('click', function (e) {
        const link = e.target.closest('.amx-pagination a');
        if (!link) return;

        e.preventDefault();
        const url = new URL(link.href);
        const pageMatch = url.pathname.match(/page\/(\d+)/) || url.search.match(/[?&]paged=(\d+)/);
        const page = pageMatch ? pageMatch[1] : 1;

        const activeBtn = filterNav.querySelector('.amx-filter-btn.is-active');
        const filterValue = activeBtn ? activeBtn.getAttribute('data-filter') : '*';

        fetchProjectsAjax(container, {
          category: filterValue === '*' ? '' : filterValue,
          page: page
        });
      });
    }
  });

  /**
   * Client-Side Instant Filtering
   */
  function filterClientSide(container, filterValue) {
    const cards = container.querySelectorAll('.amx-card');
    let visibleCount = 0;

    cards.forEach(function (card) {
      const cardCategories = (card.getAttribute('data-categories') || '').split(' ');

      if (filterValue === '*' || cardCategories.includes(filterValue)) {
        card.style.display = 'flex';
        card.style.opacity = '0';
        card.style.transform = 'scale(0.96)';
        setTimeout(function () {
          card.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
          card.style.opacity = '1';
          card.style.transform = 'scale(1)';
        }, 10);
        visibleCount++;
      } else {
        card.style.display = 'none';
      }
    });

    let noResults = container.querySelector('.amx-filter-empty');
    if (visibleCount === 0) {
      if (!noResults) {
        noResults = document.createElement('div');
        noResults.className = 'amx-empty-state amx-filter-empty';
        noResults.innerHTML = '<p>No projects currently found in this category.</p>';
        const grid = container.querySelector('.amx-projects-grid');
        if (grid) grid.parentNode.insertBefore(noResults, grid.nextSibling);
      } else {
        noResults.style.display = 'block';
      }
    } else if (noResults) {
      noResults.style.display = 'none';
    }
  }

  /**
   * Server-Side AJAX Fetching
   */
  function fetchProjectsAjax(container, params) {
    const grid = container.querySelector('.amx-projects-grid');
    const pagination = container.querySelector('.amx-pagination');

    if (grid) {
      grid.style.opacity = '0.4';
      grid.style.pointerEvents = 'none';
    }

    const formData = new FormData();
    formData.append('action', 'amannex_filter_projects');
    formData.append('nonce', window.amannexAjax.nonce);
    formData.append('page', params.page || 1);
    formData.append('category', params.category || '');
    formData.append('status', container.getAttribute('data-status') || '');
    formData.append('orderby', container.getAttribute('data-orderby') || 'date');
    formData.append('order', container.getAttribute('data-order') || 'DESC');
    formData.append('posts_per_page', container.getAttribute('data-count') || 6);

    fetch(window.amannexAjax.ajax_url, {
      method: 'POST',
      body: formData
    })
      .then(function (res) { return res.json(); })
      .then(function (response) {
        if (grid) {
          grid.style.opacity = '1';
          grid.style.pointerEvents = 'auto';
        }

        if (response.success && response.data) {
          if (grid) grid.innerHTML = response.data.html;

          if (pagination) {
            pagination.innerHTML = response.data.pagination || '';
          }
        }
      })
      .catch(function (err) {
        console.error('Amannex Projects AJAX Error:', err);
        if (grid) {
          grid.style.opacity = '1';
          grid.style.pointerEvents = 'auto';
        }
      });
  }

  /* -------------------------------------------------------------
     2. Single Project Gallery Lightbox
  ------------------------------------------------------------- */
  const galleryThumbs = document.querySelectorAll('.amx-gallery-thumb');
  if (galleryThumbs.length > 0) {
    let lightbox = document.createElement('div');
    lightbox.className = 'amx-lightbox';
    lightbox.innerHTML = `
      <div class="amx-lightbox__overlay"></div>
      <div class="amx-lightbox__dialog">
        <button type="button" class="amx-lightbox__close" aria-label="Close image preview">&times;</button>
        <img class="amx-lightbox__image" src="" alt="" />
      </div>
    `;
    document.body.appendChild(lightbox);

    const lightboxImg = lightbox.querySelector('.amx-lightbox__image');
    const overlay     = lightbox.querySelector('.amx-lightbox__overlay');
    const closeBtn    = lightbox.querySelector('.amx-lightbox__close');

    function closeLightbox() {
      lightbox.classList.remove('is-open');
      lightboxImg.src = '';
    }

    galleryThumbs.forEach(function (thumb) {
      thumb.addEventListener('click', function (e) {
        e.preventDefault();
        const fullUrl = this.getAttribute('href');
        const altText = this.getAttribute('title') || '';

        lightboxImg.src = fullUrl;
        lightboxImg.alt = altText;
        lightbox.classList.add('is-open');
      });
    });

    closeBtn.addEventListener('click', closeLightbox);
    overlay.addEventListener('click', closeLightbox);
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && lightbox.classList.contains('is-open')) {
        closeLightbox();
      }
    });
  }
});
