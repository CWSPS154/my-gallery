/*
 * my-gallery lightbox. Vanilla JS, no dependencies.
 * Each [data-mg-gallery] holds [data-mg-item] links (data-type: image | video | youtube, data-src, data-alt, data-caption)
 * and one <dialog data-mg-lightbox>.
 */
(() => {
  'use strict';

  const SWIPE_DISTANCE = 50;

  const create = (tag, props) => Object.assign(document.createElement(tag), props);

  const mediaFor = ({ type, src, alt = '' }) => {
    if (type === 'video') {
      return create('video', { src, controls: true, playsInline: true, preload: 'metadata' });
    }

    if (type === 'youtube') {
      // Created only when opened, so nothing loads from YouTube until the visitor asks for it.
      const frame = create('iframe', { src, title: alt, allowFullscreen: true, referrerPolicy: 'strict-origin-when-cross-origin' });
      frame.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
      return frame;
    }

    return create('img', { src, alt });
  };

  const init = (root) => {
    const items = [...root.querySelectorAll('[data-mg-item]')];
    const dialog = root.querySelector('[data-mg-lightbox]');

    if (!items.length || !dialog || typeof dialog.showModal !== 'function') {
      return;
    }

    const stage = dialog.querySelector('[data-mg-stage]');
    const caption = dialog.querySelector('[data-mg-caption]');
    const prev = dialog.querySelector('[data-mg-prev]');
    const next = dialog.querySelector('[data-mg-next]');
    const fullscreen = dialog.querySelector('[data-mg-fullscreen]');
    const closeButton = dialog.querySelector('[data-mg-close]');

    if (!stage) {
      return; // markup was customised without a stage: leave the links as plain links
    }
    let index = 0;
    let trigger = null;
    let startX = null;
    let swiped = false;

    const exitFullscreen = () => {
      if (document.fullscreenElement) {
        document.exitFullscreen().catch(() => {});
      }
    };

    [prev, next].forEach((button) => button && (button.hidden = items.length < 2));
    if (fullscreen) {
      fullscreen.hidden = !document.fullscreenEnabled;
    }

    const show = (i) => {
      index = (i + items.length) % items.length;
      const data = items[index].dataset;

      stage.replaceChildren(mediaFor(data)); // also stops the previous video / iframe
      if (caption) {
        caption.textContent = data.caption || '';
        caption.hidden = !data.caption;
      }
    };

    const open = (i) => {
      trigger = items[i];
      show(i);
      dialog.showModal();
    };

    items.forEach((item, i) => item.addEventListener('click', (event) => {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return; // let "open in new tab" work
      }
      event.preventDefault();
      open(i);
    }));

    prev?.addEventListener('click', () => show(index - 1));
    next?.addEventListener('click', () => show(index + 1));
    closeButton?.addEventListener('click', () => dialog.close());

    fullscreen?.addEventListener('click', () => {
      if (document.fullscreenElement) {
        exitFullscreen();
      } else {
        dialog.requestFullscreen?.().catch(() => {});
      }
    });

    // Esc closes natively (the dialog's cancel event). Arrow keys navigate, except while a video
    // has focus, where they seek and change the volume.
    dialog.addEventListener('keydown', (event) => {
      if (event.target instanceof HTMLMediaElement) {
        return;
      }
      if (event.key === 'ArrowLeft') {
        show(index - 1);
      } else if (event.key === 'ArrowRight') {
        show(index + 1);
      }
    });

    // A click on the dark area around the media closes.
    dialog.addEventListener('click', (event) => {
      if (swiped) {
        swiped = false;
        return;
      }
      if (event.target === dialog || event.target === stage) {
        dialog.close();
      }
    });

    stage.addEventListener('pointerdown', (event) => {
      startX = event.clientX;
      swiped = false;
    });
    stage.addEventListener('pointercancel', () => { startX = null; });
    stage.addEventListener('pointerup', (event) => {
      if (startX === null) {
        return;
      }
      const distance = event.clientX - startX;
      startX = null;
      swiped = Math.abs(distance) > SWIPE_DISTANCE;
      if (swiped) {
        show(index + (distance < 0 ? 1 : -1));
      }
    });

    dialog.addEventListener('close', () => {
      stage.replaceChildren();
      exitFullscreen();
      trigger?.focus();
    });
  };

  // One broken gallery must not stop the others from working.
  const boot = () => document.querySelectorAll('[data-mg-gallery]').forEach((root) => {
    try {
      init(root);
    } catch (error) {
      console.error('my-gallery: lightbox failed to start', error);
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
