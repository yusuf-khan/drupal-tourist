((Drupal, once) => {
  Drupal.behaviors.travelCatalog = {
    attach(context) {
      once('travel-filters', '.travel-filters--catalog', context).forEach((form) => {
        form.addEventListener('submit', async (event) => {
          event.preventDefault();
          const catalog = form.closest('.travel-catalog');
          if (catalog.getAttribute('aria-busy') === 'true') {
            return;
          }
          const url = new URL(form.action);
          const values = new FormData(form);
          for (const [key, value] of values) {
            if (value !== '') {
              url.searchParams.set(key, value);
            }
          }
          catalog.setAttribute('aria-busy', 'true');
          try {
            const response = await fetch(url);
            if (!response.ok) {
              throw new Error('Catalog request failed.');
            }
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const replacement = html.querySelector('.travel-catalog');
            if (!replacement) {
              throw new Error('Catalog results missing.');
            }
            Drupal.detachBehaviors(catalog);
            catalog.replaceWith(replacement);
            Drupal.attachBehaviors(replacement.parentElement);
            history.pushState(null, '', url);
            const result = replacement.querySelector('.travel-result-count, .travel-empty');
            if (result) {
              result.setAttribute('tabindex', '-1');
              result.focus();
            }
          }
          catch {
            window.location.assign(url);
          }
        });
      });
      once('travel-history', 'html', context).forEach(() => {
        window.addEventListener('popstate', () => {
          if (document.querySelector('.travel-catalog')) {
            window.location.reload();
          }
        });
      });
    },
  };
  Drupal.behaviors.travelGallery = {
    attach(context) {
      once('travel-gallery', '.travel-tour__gallery', context).forEach((gallery) => {
        const dialog = gallery.querySelector('dialog');
        if (!dialog || typeof dialog.showModal !== 'function') {
          return;
        }
        const preview = dialog.querySelector('img');
        gallery.querySelectorAll('img[src]').forEach((image) => {
          if (image.closest('a, button, dialog')) {
            return;
          }
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'travel-gallery-trigger';
          button.setAttribute('aria-label', Drupal.t('Enlarge tour photo'));
          image.before(button);
          button.append(image);
          button.addEventListener('click', () => {
            preview.src = image.currentSrc || image.src;
            preview.alt = image.alt;
            dialog.showModal();
          });
        });
      });
    },
  };
})(Drupal, once);
