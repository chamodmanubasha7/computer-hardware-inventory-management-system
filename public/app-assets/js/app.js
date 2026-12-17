(function () {
    const menu = document.querySelector('[data-editorial-menu]');
    const menuToggle = document.querySelector('[data-editorial-menu-toggle]');
    const menuClose = document.querySelector('[data-editorial-menu-close]');

    const searchDrawer = document.querySelector('[data-editorial-search]');
    const searchToggle = document.querySelector('[data-editorial-search-toggle]');
    const searchClose = document.querySelector('[data-editorial-search-close]');
    const searchInput = searchDrawer ? searchDrawer.querySelector('input[type="search"], input[name="q"]') : null;

    const accountToggle = document.querySelector('[data-account-toggle]');
    const accountDropdown = document.querySelector('[data-account-dropdown]');

    function closeAccountDropdown(returnFocus) {
        if (!accountDropdown || !accountDropdown.classList.contains('is-open')) return;
        accountDropdown.classList.remove('is-open');
        if (accountToggle) {
            accountToggle.setAttribute('aria-expanded', 'false');
            if (returnFocus) accountToggle.focus();
        }
    }

    function closeSearchDrawer(returnFocus) {
        if (!searchDrawer || !searchDrawer.classList.contains('is-open')) return;
        searchDrawer.classList.remove('is-open');
        searchDrawer.setAttribute('aria-hidden', 'true');
        if (searchToggle) {
            searchToggle.setAttribute('aria-expanded', 'false');
            if (returnFocus) searchToggle.focus();
        }
    }

    function openSearchDrawer() {
        if (!searchDrawer) return;
        closeAccountDropdown(false);
        const isOpen = searchDrawer.classList.contains('is-open');
        if (isOpen) {
            closeSearchDrawer(false);
            return;
        }
        searchDrawer.classList.add('is-open');
        searchDrawer.setAttribute('aria-hidden', 'false');
        if (searchToggle) searchToggle.setAttribute('aria-expanded', 'true');
        if (searchInput) {
            setTimeout(function () {
                searchInput.focus();
            }, 20);
        }
    }

    function closeMenu(returnFocus) {
        if (!menu || !menu.classList.contains('is-open')) return;
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', 'false');
            if (returnFocus !== false) menuToggle.focus();
        }
    }

    function openMenu() {
        if (!menu) return;
        closeAccountDropdown(false);
        closeSearchDrawer(false);
        menu.classList.add('is-open');
        menu.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        if (menuToggle) menuToggle.setAttribute('aria-expanded', 'true');
        if (menuClose) menuClose.focus();
    }

    if (menuToggle) menuToggle.addEventListener('click', openMenu);
    if (menuClose) menuClose.addEventListener('click', function () { closeMenu(true); });

    if (searchToggle) searchToggle.addEventListener('click', openSearchDrawer);
    if (searchClose) searchClose.addEventListener('click', function () { closeSearchDrawer(true); });

    if (accountToggle && accountDropdown) {
        accountToggle.addEventListener('click', function (event) {
            event.stopPropagation();
            closeSearchDrawer(false);
            const willOpen = !accountDropdown.classList.contains('is-open');
            accountDropdown.classList.toggle('is-open', willOpen);
            accountToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    }

    document.addEventListener('click', function (event) {
        if (accountDropdown && accountDropdown.classList.contains('is-open')) {
            if (!accountDropdown.contains(event.target) && (!accountToggle || !accountToggle.contains(event.target))) {
                closeAccountDropdown(false);
            }
        }
        if (searchDrawer && searchDrawer.classList.contains('is-open')) {
            if (!searchDrawer.contains(event.target) && (!searchToggle || !searchToggle.contains(event.target))) {
                closeSearchDrawer(false);
            }
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            if (menu && menu.classList.contains('is-open')) {
                closeMenu(true);
            }
            if (searchDrawer && searchDrawer.classList.contains('is-open')) {
                closeSearchDrawer(true);
            }
            if (accountDropdown && accountDropdown.classList.contains('is-open')) {
                closeAccountDropdown(true);
            }
        }

        if (event.key === 'Tab' && menu && menu.classList.contains('is-open')) {
            const focusable = menu.querySelectorAll('a[href], button:not([disabled])');
            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(this.dataset.passwordToggle);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            const showing = input.type === 'text';
            this.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
            this.setAttribute('aria-pressed', showing ? 'true' : 'false');
            const icon = this.querySelector('i');
            if (icon) icon.className = showing ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    document.querySelectorAll('[data-inventory-view]').forEach(function (button) {
        button.addEventListener('click', function () {
            const view = this.dataset.inventoryView;
            document.querySelectorAll('[data-inventory-panel]').forEach(function (panel) {
                panel.classList.toggle('d-none', panel.dataset.inventoryPanel !== view);
            });
            document.querySelectorAll('[data-inventory-view]').forEach(function (item) {
                const isActive = item === button;
                item.classList.toggle('active', isActive);
                item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
        });
    });

    const deleteModal = document.getElementById('deleteAccountModal');
    if (deleteModal) {
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            const form = document.getElementById('deleteAccountForm');
            const name = document.getElementById('deleteAccountName');
            const pass = document.getElementById('deleteAdminPassword');
            if (trigger && trigger.dataset && trigger.dataset.deleteAccount && form) {
                form.action = trigger.dataset.deleteAccount;
            }
            if (trigger && trigger.dataset && trigger.dataset.deleteName && name) {
                name.textContent = trigger.dataset.deleteName;
            }
            if (pass) pass.value = '';
        });
    }

    const confirmModalEl = document.getElementById('confirmActionModal');
    if (confirmModalEl && typeof bootstrap !== 'undefined') {
        const confirmModal = new bootstrap.Modal(confirmModalEl);
        const confirmTitle = document.getElementById('confirmActionModalLabel');
        const confirmMessage = document.getElementById('confirmActionMessage');
        const confirmProceed = document.getElementById('confirmActionProceed');
        let pendingForm = null;

        document.querySelectorAll('form[data-confirm-message]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.confirmed === 'true') {
                    form.dataset.confirmed = '';
                    return;
                }
                event.preventDefault();
                pendingForm = form;
                if (confirmTitle) {
                    confirmTitle.textContent = form.dataset.confirmTitle || 'Confirm Action';
                }
                if (confirmMessage) {
                    confirmMessage.textContent = form.dataset.confirmMessage || 'Are you sure you want to proceed?';
                }
                if (confirmProceed) {
                    confirmProceed.textContent = form.dataset.confirmButton || 'Confirm';
                    confirmProceed.className = form.dataset.confirmVariant === 'danger'
                        ? 'btn btn-danger'
                        : 'btn btn-primary';
                }
                confirmModal.show();
            });
        });

        // Role dropdowns: choosing a new role opens the confirm dialog; cancelling restores
        // the old value. Labels come from the dropdown's own options.
        const roleConsequences = {
            admin: 'Admins get full access to inventory, user management, audit logs and reports.',
            staff: 'Staff can add and edit hardware, categories and assignments, but cannot manage accounts or view audit reports.',
            user: 'They will only be able to browse the shop and manage their own profile.'
        };
        let pendingRoleForm = null;

        const resetRoleSelect = function (form) {
            if (form && form.dataset.roleSubmitting !== 'true') {
                const select = form.querySelector('[data-role-select]');
                if (select) select.value = select.dataset.current;
            }
        };

        document.querySelectorAll('form[data-role-form]').forEach(function (form) {
            const select = form.querySelector('[data-role-select]');
            const save = form.querySelector('[data-role-save]');
            if (!select) return;
            if (save) save.hidden = true;

            const labelFor = function (value) {
                const option = select.querySelector('option[value="' + value + '"]');
                return option ? option.textContent.trim() : value;
            };

            select.addEventListener('change', function () {
                const from = select.dataset.current;
                const to = select.value;
                if (to === from) return;
                pendingRoleForm = form;

                form.dataset.confirmTitle = 'Change role';
                form.dataset.confirmMessage = 'Change ' + form.dataset.accountName + ' from ' + labelFor(from) + ' to ' + labelFor(to) + '? ' + (roleConsequences[to] || '');
                form.dataset.confirmButton = 'Make ' + labelFor(to);
                form.dataset.confirmVariant = to === 'admin' ? 'primary' : 'danger';
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.dispatchEvent(new Event('submit', { cancelable: true }));
                }
            });
        });

        confirmModalEl.addEventListener('hidden.bs.modal', function () {
            resetRoleSelect(pendingRoleForm);
            pendingRoleForm = null;
        });

        if (confirmProceed) {
            confirmProceed.addEventListener('click', function () {
                if (pendingRoleForm) pendingRoleForm.dataset.roleSubmitting = 'true';
            });
            confirmProceed.addEventListener('click', function () {
                if (!pendingForm) return;
                pendingForm.dataset.confirmed = 'true';
                confirmModal.hide();
                if (typeof pendingForm.requestSubmit === 'function') {
                    pendingForm.requestSubmit();
                } else {
                    pendingForm.submit();
                }
                pendingForm = null;
            });
        }
    }

    const zoomModalEl = document.getElementById('imageZoomModal');
    if (zoomModalEl) {
        zoomModalEl.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            const img = document.getElementById('imageZoomTarget');
            const title = document.getElementById('imageZoomModalLabel');
            if (trigger && img && trigger.dataset.zoomSrc) {
                img.src = trigger.dataset.zoomSrc;
                img.alt = trigger.dataset.zoomTitle || 'Hardware preview';
            }
            if (trigger && title && trigger.dataset.zoomTitle) {
                title.textContent = trigger.dataset.zoomTitle;
            }
        });
    }

    // Product galleries: thumbnails and arrows swap the main image; the zoom follows it.
    document.querySelectorAll('[data-gallery]').forEach(function (gallery) {
        const main = gallery.querySelector('[data-gallery-main]');
        const thumbs = Array.prototype.slice.call(gallery.querySelectorAll('[data-gallery-thumb]'));
        const counter = gallery.querySelector('[data-gallery-counter]');
        const zoomButton = gallery.querySelector('[data-gallery-zoom]');
        if (!main || thumbs.length < 2) return;
        let current = 0;

        const show = function (index) {
            index = (index + thumbs.length) % thumbs.length;
            if (index === current) return;
            current = index;
            const src = thumbs[index].dataset.src;
            main.classList.add('is-fading');
            window.setTimeout(function () {
                main.src = src;
                main.alt = main.alt.replace(/image \d+ of/, 'image ' + (index + 1) + ' of');
                main.classList.remove('is-fading');
            }, 160);
            [main, zoomButton].forEach(function (el) {
                if (el && el.dataset.zoomSrc) el.dataset.zoomSrc = src;
            });
            thumbs.forEach(function (thumb, i) {
                thumb.classList.toggle('is-active', i === index);
                if (i === index) thumb.setAttribute('aria-current', 'true');
                else thumb.removeAttribute('aria-current');
            });
            thumbs[index].scrollIntoView({ block: 'nearest', inline: 'nearest' });
            if (counter) counter.textContent = (index + 1) + ' / ' + thumbs.length;
        };

        thumbs.forEach(function (thumb, i) {
            thumb.addEventListener('click', function () { show(i); });
        });
        const prev = gallery.querySelector('[data-gallery-prev]');
        const next = gallery.querySelector('[data-gallery-next]');
        if (prev) prev.addEventListener('click', function () { show(current - 1); });
        if (next) next.addEventListener('click', function () { show(current + 1); });
        gallery.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') { show(current - 1); event.preventDefault(); }
            if (event.key === 'ArrowRight') { show(current + 1); event.preventDefault(); }
        });
    });

    // Add / Edit hardware image manager: previews, drag and drop, main image, removal.
    document.querySelectorAll('[data-image-manager]').forEach(function (manager) {
        const input = manager.querySelector('[data-image-input]');
        const drop = manager.querySelector('[data-image-drop]');
        const previews = manager.querySelector('[data-image-previews]');
        const message = manager.querySelector('[data-image-message]');
        const empty = manager.querySelector('[data-image-empty]');
        if (!input || !previews || typeof DataTransfer === 'undefined') return;

        const maxImages = Number(manager.dataset.maxImages) || 8;
        const maxBytes = (Number(manager.dataset.maxSizeMb) || 4) * 1024 * 1024;
        const allowed = ['image/jpeg', 'image/png', 'image/webp'];
        let files = [];

        const keptExisting = function () {
            return manager.querySelectorAll('[data-remove-existing]:not(:checked)').length;
        };

        const ensurePrimary = function () {
            const radios = manager.querySelectorAll('input[name="primary_image"]:not(:disabled)');
            if (radios.length && !manager.querySelector('input[name="primary_image"]:checked:not(:disabled)')) {
                radios[0].checked = true;
            }
        };

        const render = function () {
            const chosen = manager.querySelector('input[name="primary_image"]:checked');
            const keepChoice = chosen ? chosen.value : '';
            previews.querySelectorAll('img').forEach(function (img) { URL.revokeObjectURL(img.src); });
            previews.innerHTML = '';
            files.forEach(function (file, index) {
                const tile = document.createElement('div');
                tile.className = 'image-tile';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = 'Preview of ' + file.name;
                const badge = document.createElement('span');
                badge.className = 'image-tile__badge';
                badge.textContent = 'New';
                const primary = document.createElement('label');
                primary.className = 'image-tile__primary';
                primary.innerHTML = '<input type="radio" name="primary_image"><span>Main</span>';
                primary.firstChild.value = 'new-' + index;
                primary.firstChild.checked = keepChoice === 'new-' + index;
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'image-tile__remove';
                remove.textContent = 'Remove';
                remove.setAttribute('aria-label', 'Remove ' + file.name);
                remove.addEventListener('click', function () {
                    files.splice(index, 1);
                    sync();
                });
                tile.append(img, badge, primary, remove);
                previews.appendChild(tile);
            });
            if (empty) empty.hidden = files.length > 0;
            ensurePrimary();
        };

        // Mirror the chosen list back into the real file input so it is what gets uploaded.
        const sync = function () {
            const transfer = new DataTransfer();
            files.forEach(function (file) { transfer.items.add(file); });
            input.files = transfer.files;
            render();
        };

        const status = manager.querySelector('[data-image-status]');
        const maxDimension = 2400;
        const baseName = function (name) { return name.replace(/\.[^.]+$/, '') || 'image'; };

        const showMessage = function (problems) {
            if (!message) return;
            message.textContent = problems.join(' ');
            message.hidden = problems.length === 0;
        };

        const canvasBlob = function (canvas, type, quality) {
            return new Promise(function (resolve) { canvas.toBlob(resolve, type, quality); });
        };

        // Photos straight from a phone or camera are usually far over the size limit, and some
        // downloads come as AVIF/GIF/BMP. Re-encode those in the browser (WebP, else JPEG),
        // scaled to at most 2400px, so they upload instead of being dropped.
        const prepareImage = async function (file) {
            if (allowed.indexOf(file.type) !== -1 && file.size <= maxBytes) {
                // .jfif and similar are plain JPEG: give them a standard extension.
                if (file.type === 'image/jpeg' && !/\.jpe?g$/i.test(file.name)) {
                    return new File([file], baseName(file.name) + '.jpg', { type: 'image/jpeg' });
                }
                return file;
            }
            if (typeof createImageBitmap === 'undefined') {
                throw new Error(file.size > maxBytes
                    ? file.name + ' is larger than ' + manager.dataset.maxSizeMb + ' MB.'
                    : file.name + ' is not a JPG, PNG or WebP image.');
            }
            let bitmap;
            try {
                bitmap = await createImageBitmap(file);
            } catch (error) {
                throw new Error(file.name + ' could not be read as an image. Save it as JPG or PNG and try again.');
            }
            for (const limit of [maxDimension, 1600, 1200]) {
                const scale = Math.min(1, limit / Math.max(bitmap.width, bitmap.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(bitmap.width * scale));
                canvas.height = Math.max(1, Math.round(bitmap.height * scale));
                canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                let blob = await canvasBlob(canvas, 'image/webp', 0.86);
                if (!blob || blob.type !== 'image/webp') blob = await canvasBlob(canvas, 'image/jpeg', 0.86);
                if (blob && blob.size <= maxBytes) {
                    bitmap.close();
                    const ext = blob.type === 'image/webp' ? '.webp' : '.jpg';
                    return new File([blob], baseName(file.name) + ext, { type: blob.type });
                }
            }
            bitmap.close();
            throw new Error(file.name + ' is still larger than ' + manager.dataset.maxSizeMb + ' MB after resizing.');
        };

        let pending = 0;
        const addFiles = async function (list) {
            const picked = Array.prototype.slice.call(list);
            const problems = [];
            pending++;
            manager.dataset.busy = 'true';
            if (status) {
                status.textContent = 'Preparing ' + picked.length + ' image' + (picked.length === 1 ? '' : 's') + '…';
                status.hidden = false;
            }
            try {
                for (const original of picked) {
                    if (keptExisting() + files.length >= maxImages) {
                        problems.push('Only ' + maxImages + ' images are allowed per item; ' + original.name + ' was not added.');
                        continue;
                    }
                    try {
                        // Give up on an image that takes unreasonably long to decode, rather than block Save.
                        const file = await Promise.race([
                            prepareImage(original),
                            new Promise(function (resolve, reject) {
                                window.setTimeout(function () { reject(new Error(original.name + ' took too long to process. Try a smaller copy of the photo.')); }, 20000);
                            })
                        ]);
                        if (!files.some(function (f) { return f.name === file.name && f.size === file.size; })) {
                            files.push(file);
                        }
                    } catch (error) {
                        problems.push(error && error.message ? error.message : original.name + ' could not be added.');
                    }
                }
            } finally {
                // Always release the busy state, so Save can never stay blocked.
                pending--;
                if (pending === 0) {
                    delete manager.dataset.busy;
                    if (status) status.hidden = true;
                }
                showMessage(problems);
                sync();
            }
        };

        // A file dropped beside the drop zone would otherwise open in the tab and lose the form.
        window.addEventListener('dragover', function (event) { event.preventDefault(); });
        window.addEventListener('drop', function (event) { event.preventDefault(); });

        input.addEventListener('change', function () {
            // The browser replaced input.files with the new pick; add it to the earlier picks.
            const picked = Array.prototype.slice.call(input.files);
            addFiles(picked);
        });

        if (drop) {
            ['dragenter', 'dragover'].forEach(function (type) {
                drop.addEventListener(type, function (event) {
                    event.preventDefault();
                    drop.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(function (type) {
                drop.addEventListener(type, function (event) {
                    event.preventDefault();
                    drop.classList.remove('is-dragover');
                });
            });
            drop.addEventListener('drop', function (event) {
                if (event.dataTransfer && event.dataTransfer.files.length) {
                    addFiles(event.dataTransfer.files);
                } else {
                    // Images dragged out of another web page arrive as a link, not a file.
                    showMessage(['That was a link to an image, not a file. Save the image to your computer first, then add it here.']);
                }
            });
        }

        manager.querySelectorAll('[data-remove-existing]').forEach(function (checkbox) {
            checkbox.addEventListener('change', function () {
                const tile = checkbox.closest('[data-image-tile]');
                const radio = tile.querySelector('input[name="primary_image"]');
                tile.classList.toggle('is-removed', checkbox.checked);
                radio.disabled = checkbox.checked;
                if (checkbox.checked) radio.checked = false;
                ensurePrimary();
            });
        });
        ensurePrimary();
    });

    // Saving with images can take a moment: show it and prevent double submits.
    document.querySelectorAll('form[data-asset-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            // Wait for photos that are still being resized, so none are left out of the save.
            const manager = form.querySelector('[data-image-manager]');
            if (manager && manager.dataset.busy === 'true') {
                event.preventDefault();
                const status = manager.querySelector('[data-image-status]');
                if (status) status.textContent = 'Still preparing images. Save again in a moment.';
                return;
            }
            const button = form.querySelector('button[type="submit"][data-busy-label]');
            if (!button) return;
            const input = form.querySelector('[data-image-input]');
            const count = input && input.files ? input.files.length : 0;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>'
                + (count ? 'Uploading ' + count + ' image' + (count === 1 ? '' : 's') + '…' : button.dataset.busyLabel);
        });
    });

    // Forms that must only be sent once (e.g. placing an order): lock the button after the first submit.
    document.querySelectorAll('form[data-submit-once]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            // A submit another handler already cancelled (e.g. failed validation) is not a send.
            if (event.defaultPrevented) return;
            if (form.dataset.submitted === 'true') {
                event.preventDefault();
                return;
            }
            form.dataset.submitted = 'true';
            const button = form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = true;
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + (button.dataset.busyLabel || 'Please wait…');
            }
        });
    });

    // Quantity inputs with − / + buttons, kept within the input's min and max.
    document.querySelectorAll('[data-qty]').forEach(function (wrap) {
        const input = wrap.querySelector('input');
        wrap.querySelectorAll('[data-qty-step]').forEach(function (button) {
            button.addEventListener('click', function () {
                const min = input.min !== '' ? Number(input.min) : -Infinity;
                const max = input.max !== '' ? Number(input.max) : Infinity;
                const next = Math.min(max, Math.max(min, (Number(input.value) || 0) + Number(button.dataset.qtyStep)));
                input.value = next;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
    });

    // Stock page: one dialog for Add, Remove, Update and the low-stock threshold, filled from the row.
    const stockModalEl = document.getElementById('stockModal');
    if (stockModalEl && typeof bootstrap !== 'undefined') {
        const stockModal = new bootstrap.Modal(stockModalEl);
        const form = stockModalEl.querySelector('[data-stock-form]');
        const title = stockModalEl.querySelector('#stockModalTitle');
        const label = stockModalEl.querySelector('[data-stock-label]');
        const submit = stockModalEl.querySelector('[data-stock-submit]');
        const error = stockModalEl.querySelector('[data-stock-error]');
        const qty = form.querySelector('[name="quantity"]');
        const target = form.querySelector('[name="new_quantity"]');
        const maxUnits = Number(form.dataset.max) || 100;
        const preview = {
            current: form.querySelector('[data-preview-current]'),
            change: form.querySelector('[data-preview-change]'),
            next: form.querySelector('[data-preview-new]')
        };
        const titles = { add: 'Add stock', remove: 'Remove stock', adjust: 'Update stock quantity', threshold: 'Low-stock threshold' };
        const buttons = { add: 'Add stock', remove: 'Remove stock', adjust: 'Confirm update', threshold: 'Save threshold' };
        let action = 'add';
        let available = 0;
        let problem = '';

        const refresh = function () {
            let change = 0;
            problem = '';
            if (action === 'add') {
                change = Number(qty.value) || 0;
                if (change < 1 || change > maxUnits) problem = 'Enter a quantity from 1 to ' + maxUnits + '.';
            } else if (action === 'remove') {
                change = -(Number(qty.value) || 0);
                if (-change < 1) problem = 'Enter a quantity of at least 1.';
                else if (-change > available) problem = 'Insufficient available stock: only ' + available + ' can be removed.';
            } else if (action === 'adjust') {
                const value = Number(target.value);
                change = (Number.isInteger(value) ? value : 0) - available;
                if (!Number.isInteger(value) || value < 0) problem = 'Enter 0 or more.';
                else if (change === 0) problem = 'That is the current quantity; nothing would change.';
                else if (Math.abs(change) > maxUnits) problem = 'One update can change at most ' + maxUnits + ' units.';
            }
            preview.current.textContent = available;
            preview.change.textContent = (change > 0 ? '+' : '') + change;
            preview.change.className = change > 0 ? 'stock-change--up' : (change < 0 ? 'stock-change--down' : '');
            preview.next.textContent = Math.max(0, available + change);
            error.textContent = problem;
            error.hidden = problem === '';
            submit.disabled = problem !== '';
        };

        document.querySelectorAll('[data-stock-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                const row = button.closest('[data-stock-product]');
                action = button.dataset.stockOpen;
                available = Number(row.dataset.stockAvailable) || 0;
                form.setAttribute('action', form.dataset.base + '/' + row.dataset.stockProduct + '/' + action);
                title.textContent = titles[action];
                submit.textContent = buttons[action];
                submit.classList.toggle('btn-danger', action === 'remove');
                submit.classList.toggle('btn-primary', action !== 'remove');
                label.textContent = row.dataset.stockName + ' · ' + available + ' available';
                // Show only this operation's fields; hidden fields are disabled so they are not sent.
                form.querySelectorAll('[data-stock-section]').forEach(function (section) {
                    const active = section.dataset.stockSection.split(' ').indexOf(action) !== -1;
                    section.hidden = !active;
                    section.querySelectorAll('input, select, textarea, button').forEach(function (field) { field.disabled = !active; });
                });
                qty.value = 1;
                qty.max = action === 'remove' ? available : maxUnits;
                target.value = available;
                form.querySelectorAll('[data-stock-input]').forEach(function (field) {
                    if (field.tagName === 'SELECT') field.selectedIndex = 0; else field.value = '';
                });
                if (action === 'threshold') form.querySelector('[name="threshold"]').value = row.dataset.stockThreshold;
                form.querySelectorAll('[data-stock-input="add"][name="reason"], [data-stock-input="adjust"]').forEach(function (field) { field.required = field.closest('[data-stock-section]').hidden === false; });
                delete form.dataset.submitted;
                refresh();
                stockModal.show();
            });
        });
        form.addEventListener('input', refresh);
        // Block only on the dialog's own validation result. (The double-submit guard disables the
        // button while the form is being sent, so the button's state must not be used here.)
        form.addEventListener('submit', function (event) {
            refresh();
            if (problem !== '') {
                event.preventDefault();
                delete form.dataset.submitted;
            }
        }, true);
    }

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealObserver = !prefersReducedMotion && 'IntersectionObserver' in window
        ? new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 })
        : null;

    document.querySelectorAll('.reveal').forEach(function (element) {
        if (revealObserver) revealObserver.observe(element);
        else element.classList.add('is-visible');
    });
})();

// Bank transfer payments: copy buttons, the checkout bank panel and the receipt preview.
(function () {
    function announce(message) {
        let toast = document.querySelector('[data-copy-toast]');
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'copy-toast';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            toast.dataset.copyToast = '';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('is-visible');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function () { toast.classList.remove('is-visible'); }, 2200);
    }

    function legacyCopy(text) {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.top = '0';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        area.setSelectionRange(0, text.length);
        let ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        document.body.removeChild(area);
        return ok;
    }

    // Clipboard API first; if the browser refuses (permissions, plain http), fall back to execCommand.
    function copyText(text) {
        const viaApi = navigator.clipboard && window.isSecureContext
            ? navigator.clipboard.writeText(text)
            : Promise.reject(new Error('no clipboard api'));
        return viaApi.catch(function () {
            if (!legacyCopy(text)) throw new Error('copy failed');
        });
    }

    document.addEventListener('click', function (event) {
        const button = event.target.closest('[data-copy]');
        if (!button) return;
        event.preventDefault();
        const label = button.dataset.copyLabel || 'Text';
        copyText(button.dataset.copy).then(function () {
            button.classList.add('is-copied');
            const text = button.querySelector('span');
            if (text) text.textContent = 'Copied';
            setTimeout(function () {
                button.classList.remove('is-copied');
                if (text) text.textContent = 'Copy';
            }, 1800);
            announce(label + ' copied to clipboard.');
        }).catch(function () {
            announce('Could not copy. Select the text and copy it manually.');
        });
    });

    // Checkout: show the bank details only while Bank transfer is selected.
    const bankPanel = document.querySelector('[data-bank-panel]');
    if (bankPanel) {
        const sync = function () {
            const chosen = document.querySelector('input[name="payment_method"]:checked');
            bankPanel.hidden = !chosen || chosen.value !== 'bank_transfer';
        };
        document.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
            radio.addEventListener('change', sync);
        });
        sync();
    }

    // Receipt upload: check type and size before sending, and preview the chosen file.
    document.querySelectorAll('[data-receipt-form]').forEach(function (form) {
        const input = form.querySelector('[data-receipt-input]');
        const preview = form.querySelector('[data-receipt-preview]');
        const empty = form.querySelector('[data-receipt-empty]');
        const drop = form.querySelector('[data-receipt-drop]');
        const maxBytes = 5 * 1024 * 1024;
        const allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        let objectUrl = null;

        function problem(file) {
            if (!file) return 'Choose your bank deposit slip or transfer receipt.';
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (allowed.indexOf(file.type) === -1 || ['jpg', 'jpeg', 'png', 'webp', 'pdf'].indexOf(ext) === -1) return 'Upload a JPG, PNG, WebP or PDF receipt.';
            if (file.size > maxBytes) return 'The receipt must be 5 MB or smaller.';
            return '';
        }

        function render() {
            const file = input.files && input.files[0];
            if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
            preview.innerHTML = '';
            if (!file) {
                preview.hidden = true;
                empty.hidden = false;
                return;
            }
            const error = problem(file);
            const card = document.createElement('span');
            card.className = 'receipt-drop__file';
            if (!error && file.type.indexOf('image/') === 0) {
                objectUrl = URL.createObjectURL(file);
                const img = document.createElement('img');
                img.src = objectUrl;
                img.alt = '';
                card.appendChild(img);
            } else {
                const icon = document.createElement('i');
                icon.className = 'bi ' + (file.type === 'application/pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark');
                card.appendChild(icon);
            }
            const meta = document.createElement('span');
            meta.className = 'receipt-drop__meta';
            const name = document.createElement('strong');
            name.textContent = file.name;
            const info = document.createElement('span');
            info.textContent = error || (Math.max(1, Math.round(file.size / 1024)) + ' KB · click to choose a different file');
            if (error) info.className = 'text-danger';
            meta.appendChild(name);
            meta.appendChild(info);
            card.appendChild(meta);
            preview.appendChild(card);
            preview.hidden = false;
            empty.hidden = true;
            drop.classList.toggle('has-error', !!error);
        }

        input.addEventListener('change', render);
        ['dragenter', 'dragover'].forEach(function (type) {
            drop.addEventListener(type, function (e) { e.preventDefault(); drop.classList.add('is-dragover'); });
        });
        ['dragleave', 'drop'].forEach(function (type) {
            drop.addEventListener(type, function () { drop.classList.remove('is-dragover'); });
        });
        drop.addEventListener('drop', function (e) {
            e.preventDefault();
            if (e.dataTransfer && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                render();
            }
        });
        // Runs before the shared submit-once handler (registered earlier, but it skips prevented submits).
        form.addEventListener('submit', function (event) {
            const error = problem(input.files && input.files[0]);
            if (error) {
                event.preventDefault();
                event.stopImmediatePropagation();
                render();
                announce(error);
            }
        }, true);
    });
})();

// Receipt image zoom on the payment verification page: click the image or the Zoom button.
(function () {
    const viewer = document.querySelector('[data-receipt-zoom]');
    if (!viewer) return;
    const button = document.querySelector('[data-receipt-zoom-toggle]');
    function toggle() {
        const zoomed = viewer.classList.toggle('is-zoomed');
        if (button) {
            button.querySelector('i').className = 'bi ' + (zoomed ? 'bi-zoom-out' : 'bi-zoom-in');
            button.querySelector('span').textContent = zoomed ? 'Fit' : 'Zoom';
            button.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
        }
    }
    viewer.querySelector('img').addEventListener('click', toggle);
    if (button) button.addEventListener('click', toggle);
})();

/*
 * Cookie consent. The visitor's choice is kept in the first-party "hw_cookie_consent" cookie
 * (consent version, consent id, time of choice in seconds, and one flag per optional category).
 * Optional scripts are printed as <script type="text/plain" data-cookie-category="..."> and are
 * only activated here once that category is allowed. Each choice is also recorded on the server.
 */
(function () {
    const root = document.querySelector('[data-cookie-consent]');
    if (!root) return;

    const NAME = 'hw_cookie_consent';
    const OPTIONAL = ['functional', 'analytics', 'marketing'];
    const version = parseInt(root.dataset.version, 10) || 1;
    const days = parseInt(root.dataset.expiryDays, 10) || 180;
    const views = {
        main: root.querySelector('[data-cookie-view="main"]'),
        preferences: root.querySelector('[data-cookie-view="preferences"]'),
    };
    const status = root.querySelector('[data-cookie-status]');
    let openedFrom = null;   // 'banner' or 'settings'
    let returnFocus = null;

    function now() { return Math.floor(Date.now() / 1000); }

    function read() {
        const match = document.cookie.match(/(?:^|;\s*)hw_cookie_consent=([^;]*)/);
        if (!match) return null;
        try {
            const c = JSON.parse(decodeURIComponent(match[1]));
            if (!c || c.v !== version || typeof c.t !== 'number' || typeof c.id !== 'string') return null;
            if (c.t + days * 86400 <= now()) return null;   // expired: ask again
            return c;
        } catch (e) {
            return null;
        }
    }

    function write(consent) {
        document.cookie = NAME + '=' + encodeURIComponent(JSON.stringify(consent))
            + '; Max-Age=' + (days * 86400) + '; Path=/; SameSite=Lax'
            + (location.protocol === 'https:' ? '; Secure' : '');
    }

    function uuid() {
        if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
        const b = crypto.getRandomValues(new Uint8Array(16));
        b[6] = (b[6] & 0x0f) | 0x40;
        b[8] = (b[8] & 0x3f) | 0x80;
        const h = Array.from(b, (x) => x.toString(16).padStart(2, '0')).join('');
        return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
    }

    function activate(consent) {
        document.querySelectorAll('script[type="text/plain"][data-cookie-category]').forEach((placeholder) => {
            const category = placeholder.dataset.cookieCategory;
            if (!consent || !consent[category]) return;
            const script = document.createElement('script');
            if (placeholder.dataset.src) {
                script.src = placeholder.dataset.src;
                script.async = true;
            } else {
                script.text = placeholder.textContent;
            }
            script.dataset.cookieActivated = category;
            placeholder.replaceWith(script);
        });
    }

    // Removes cookies that optional scripts may have set, after their consent is withdrawn.
    function clearOptionalCookies(categories) {
        const patterns = { analytics: /^(_ga|_ga_.*|_gid|_gat.*)$/, marketing: /^(_gcl_.*|_fbp|_fbc)$/, functional: null };
        const host = location.hostname;
        const domains = ['', host, '.' + host, '.' + host.split('.').slice(-2).join('.')];
        document.cookie.split(';').forEach((part) => {
            const name = part.split('=')[0].trim();
            categories.forEach((category) => {
                const pattern = patterns[category];
                if (!pattern || !pattern.test(name)) return;
                domains.forEach((domain) => {
                    document.cookie = name + '=; Max-Age=0; Path=/' + (domain ? '; Domain=' + domain : '');
                });
            });
        });
    }

    function record(consent, action) {
        const body = JSON.stringify({
            id: consent.id, action: action,
            functional: consent.functional, analytics: consent.analytics, marketing: consent.marketing,
        });
        try {
            fetch(root.dataset.endpoint, {
                method: 'POST', body: body, keepalive: true, credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            }).catch(() => {});
        } catch (e) { /* the choice is still kept in the cookie */ }
    }

    function showView(name) {
        Object.keys(views).forEach((key) => { views[key].hidden = key !== name; });
        root.querySelector('[role="dialog"]').setAttribute('aria-labelledby', name === 'main' ? 'cookieConsentTitle' : 'cookiePreferencesTitle');
        if (status) status.textContent = '';
    }

    function setToggles(consent) {
        root.querySelectorAll('[data-cookie-category-toggle]').forEach((input) => {
            input.checked = !!(consent && consent[input.dataset.cookieCategoryToggle]);
        });
    }

    function open(view, from) {
        openedFrom = from;
        root.hidden = false;
        document.body.classList.add('has-cookie-consent');
        showView(view);
        if (view === 'preferences') {
            setToggles(read());
            root.querySelector('#cookiePreferencesTitle').focus();
        }
    }

    function close() {
        root.hidden = true;
        document.body.classList.remove('has-cookie-consent');
        if (returnFocus && document.contains(returnFocus)) returnFocus.focus();
        returnFocus = null;
    }

    function save(choices, action) {
        if (!navigator.cookieEnabled) {
            if (status) status.textContent = 'Your browser is blocking cookies, so this choice cannot be remembered.';
            return;
        }
        const previous = read();
        const consent = { v: version, id: previous ? previous.id : uuid(), t: now() };
        OPTIONAL.forEach((key) => { consent[key] = !!choices[key]; });
        write(consent);
        record(consent, action);

        const withdrawn = previous ? OPTIONAL.filter((key) => previous[key] && !consent[key]) : [];
        if (withdrawn.length) clearOptionalCookies(withdrawn);
        close();
        document.dispatchEvent(new CustomEvent('cookieconsent:change', { detail: consent }));

        // Scripts that already ran cannot be unloaded; reload so withdrawn categories stop running.
        const running = withdrawn.some((key) => document.querySelector('script[data-cookie-activated="' + key + '"]'));
        if (running) {
            location.reload();
            return;
        }
        activate(consent);
    }

    function all(value) {
        const choices = {};
        OPTIONAL.forEach((key) => { choices[key] = value; });
        return choices;
    }

    function back() {
        // Leaving the preferences panel is never consent.
        if (openedFrom === 'settings' && read()) close();
        else showView('main');
    }

    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-cookie-action]');
        if (!button) return;
        switch (button.dataset.cookieAction) {
            case 'manage':
                open('preferences', 'banner');
                break;
            case 'accept-all':
                save(all(true), 'accept_all');
                break;
            case 'reject-optional':
                save(all(false), 'reject_optional');
                break;
            case 'save': {
                const choices = {};
                root.querySelectorAll('[data-cookie-category-toggle]').forEach((input) => {
                    choices[input.dataset.cookieCategoryToggle] = input.checked;
                });
                const count = OPTIONAL.filter((key) => choices[key]).length;
                save(choices, count === OPTIONAL.length ? 'accept_all' : (count === 0 ? 'reject_optional' : 'custom'));
                break;
            }
            case 'back':
                back();
                break;
        }
    });

    root.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !views.preferences.hidden) {
            event.preventDefault();
            back();
        }
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-cookie-settings]');
        if (!trigger) return;
        event.preventDefault();
        returnFocus = trigger;
        open('preferences', 'settings');
    });

    window.hwCookieConsent = {
        get: read,
        allows: (category) => category === 'necessary' || !!(read() || {})[category],
        open: () => open('preferences', 'settings'),
    };

    const existing = read();
    if (existing) activate(existing);
    else open('main', 'banner');
})();

/* Checkout: keep the "Review before you order" summary in step with the form. */
(function () {
    const address = document.querySelector('[data-review-address]');
    const payment = document.querySelector('[data-review-payment]');
    if (!address || !payment) return;
    const form = address.closest('form');
    const value = (name) => (form.querySelector('[name="' + name + '"]') || {}).value || '';
    function update() {
        const parts = [value('delivery_address').trim(), (value('delivery_city').trim() + ' ' + value('delivery_postal_code').trim()).trim()].filter(Boolean);
        address.textContent = parts.length ? parts.join(', ') : '—';
        const chosen = form.querySelector('input[name="payment_method"]:checked');
        payment.textContent = chosen ? chosen.closest('label').querySelector('strong').textContent.trim() : 'Choose a payment method';
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();

/* Reset password: live checklist of the password rules (the server checks them again). */
(function () {
    document.querySelectorAll('[data-password-rules]').forEach(function (list) {
        var input = document.getElementById(list.dataset.passwordRules);
        if (!input) return;
        var tests = {
            length: function (v) { return v.length >= 8 && new Blob([v]).size <= 72; },
            letter: function (v) { return /\p{L}/u.test(v); },
            number: function (v) { return /\d/.test(v); }
        };
        var update = function () {
            list.querySelectorAll('[data-rule]').forEach(function (item) {
                var met = tests[item.dataset.rule](input.value);
                item.classList.toggle('is-met', met);
                var icon = item.querySelector('i');
                if (icon) icon.className = met ? 'bi bi-check-circle-fill' : 'bi bi-circle';
            });
        };
        input.addEventListener('input', update);
        update();
    });
})();
