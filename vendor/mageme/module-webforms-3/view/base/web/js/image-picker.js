'use strict';
(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.mmImagePicker = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {

    // ==================== UTILITY FUNCTIONS ====================
    const domUtils = {
        createElement(tag, attrs = {}, children = []) {
            const element = document.createElement(tag);

            Object.entries(attrs).forEach(([key, value]) => {
                if (key === 'className') {
                    element.className = value;
                } else if (key === 'style' && typeof value === 'object') {
                    Object.assign(element.style, value);
                } else if (key.startsWith('on') && typeof value === 'function') {
                    element.addEventListener(key.substring(2).toLowerCase(), value);
                } else if(key === 'textContent') {
                    element.textContent = value;
                } else if(key === 'innerHTML') {
                    element.innerHTML = value;
                } else {
                    element.setAttribute(key, value);
                }
            });

            children.forEach(child => {
                if (typeof child === 'string') {
                    element.appendChild(document.createTextNode(child));
                } else if (child) {
                    element.appendChild(child);
                }
            });

            return element;
        },

        toggleClass(element, className, condition) {
            const classes = className.split(' ');
            classes.forEach(c => element.classList.toggle(c, condition));
        },

        showElement(element, show = true, flex = false) {
            element.style.display = show ? flex ? 'flex' : 'block' : 'none';
        }
    };

    const arrayUtils = {
        areEqual(a, b) {
            if (!a || !b || a.length !== b.length) return false;
            const sortedA = [...a].sort();
            const sortedB = [...b].sort();
            return sortedA.every((val, idx) => val === sortedB[idx]);
        },

        toggleValue(array, value) {
            const index = array.indexOf(value);
            if (index === -1) {
                return [...array, value];
            }
            return array.filter(v => v !== value);
        }
    };

    const DEFAULT_OPTIONS = {
        hideSelect: true,
        showLabel: false,
        initialLimit: 10,
        showMoreButton: true,
        showLettersNav: true,
        imgPlaceholder: 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
        texts: {
            popupTitle: 'Select an Image',
            moreButton: 'More...',
            confirmButton: 'Confirm',
            confirmPopupClose: 'You didn\'t confirm the selection. Do you want to close the window?',
            searchInput: 'Search...',
            allLetters: 'ALL'
        },
        classNames: {
            badgeContainer: 'mm-image-picker-badge-container',
            badge: 'mm-image-picker-selected-badge',
            thumbnail: 'thumbnail',
            imagePickerImage: 'image_picker_image',
            imagePickerLetter: 'mm-image-picker-popup-letter',
            imagePickerPreview: 'mm-image-picker-preview',
            imagePickerPreviewImg: 'mm-image-picker-preview-img',
            lettersNav: 'mm-image-picker-popup-letters-nav',
            lettersNavActive: 'active',
            pickerSelector: 'thumbnails image_picker_selector',
            popupSelector: 'thumbnails image_picker_selector popup-selector',
            searchContainer: 'mm-image-picker-popup-search-container',
            searchInput: 'mm-image-picker-search-input',
            selected: 'selected',
            selectedIndicator: 'mm-image-picker-popup-selected-indicator',
            moreButton: 'more-button',
            moreBtn: 'more-btn',
            popup: 'mm-image-picker-popup',
            popupContent: 'mm-image-picker-popup-content',
            popupHeader: 'mm-image-picker-popup-header',
            popupClose: 'mm-image-picker-popup-close',
            popupTitle: 'mm-image-picker-popup-title',
            popupBody: 'mm-image-picker-popup-body',
            popupFooter: 'mm-image-picker-popup-footer',
            okButton: 'mm-image-picker-popup-ok-button',
            caption: 'caption'
        }
    };

    const sanitizedOptions = (opts = {}) => {
        const mergedOptions = { ...DEFAULT_OPTIONS };

        for (const key in opts) {
            if (opts.hasOwnProperty(key)) {
                if (key === 'texts' && typeof opts[key] === 'object') {
                    mergedOptions.texts = { ...DEFAULT_OPTIONS.texts, ...opts[key] };
                } else {
                    mergedOptions[key] = opts[key];
                }
            }
        }

        return mergedOptions;
    };

    // ==================== PREVIEW BOX ====================
    const createPreviewBox = (opts = {}) => {
        let previewBox = document.getElementById('mmImagePickerPreview');
        if (!previewBox) {
            previewBox = domUtils.createElement('div', { id: 'mmImagePickerPreview', className: opts.classNames.imagePickerPreview }, [
                domUtils.createElement('img', {className: opts.classNames.imagePickerPreviewImg}),
                domUtils.createElement('div', { className: opts.classNames.caption, 'data-role' : 'caption' })
            ]);
            document.body.appendChild(previewBox);
        }
        return previewBox;
    };


    // ==================== IMAGE PICKER OPTION ====================
    class ImagePickerOption {
        constructor(optionElement, picker, opts = {}) {
            this.picker = picker;
            this.opts = sanitizedOptions(opts);
            this.classNames = opts.classNames || {};
            this.option = optionElement;
            this.clicked = this.clicked.bind(this);
            this.ImagePickerPreviewBox = createPreviewBox(opts);

            this.node = optionElement.tagName === 'LI'
                ? this.initExistingNode()
                : this.createNode();
        }

        destroy() {
            const thumbnails = this.node.querySelectorAll('[data-role="thumbnail"]');
            thumbnails.forEach(thumbnail => thumbnail.removeEventListener("click", this.clicked));
        }

        hasImage() {
            return this.option.getAttribute("data-img-src") !== null;
        }

        isBlank() {
            return !(this.value() != null && this.value() !== "");
        }

        isSelected() {
            const selectValue = this.picker.getValue();
            return this.picker.multiple
                ? selectValue.includes(this.value())
                : this.value() === selectValue;
        }

        markAsSelected() {
            const classes = this.classNames.selected.split(' ');
            this.node.querySelectorAll('[data-role="thumbnail"]')
                .forEach(thumbnail => classes.forEach(c => domUtils.toggleClass(thumbnail, c, true)));
        }

        unmarkAsSelected() {
            const classes = this.classNames.selected.split(' ');
            this.node.querySelectorAll('[data-role="thumbnail"]')
                .forEach(thumbnail => classes.forEach(c => domUtils.toggleClass(thumbnail, c, false)));
        }

        value() {
            return this.option.value;
        }

        label() {
            return this.option.dataset.imgLabel || this.option.textContent;
        }

        clicked(event) {
            this.picker.toggle(this, event);
            if (this.opts.clicked) this.opts.clicked.call(this.picker.select, this, event);
            if (this.opts.selected && this.isSelected()) {
                this.opts.selected.call(this.picker.select, this, event);
            }
        }

        setupPreviewHandler(image, thumbnail) {
            if (Number(this.option.dataset.previewEnabled) <= 0) return;

            let mouseoverTimeout;

            const handleMouseOver = () => {
                mouseoverTimeout = setTimeout(() => {
                    const { previewWidth, previewHeight, imgWidth, fullImgSrc, imgAlt } = this.option.dataset;
                    const minScreenWidth = parseInt(previewWidth) + parseInt(imgWidth) + 10;
                    const screenWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;

                    if (screenWidth > minScreenWidth) {
                        const previewImg = this.ImagePickerPreviewBox.querySelector("img", this.opts.classNames.imagePickerPreviewImg);

                        if (previewWidth) previewImg.style.maxWidth = `${previewWidth}px`;
                        if (previewHeight) previewImg.style.maxHeight = `${previewHeight}px`;

                        previewImg.src = fullImgSrc;

                        if (this.opts.showLabel) {
                            this.ImagePickerPreviewBox.querySelector('[data-role="caption"]').textContent = imgAlt;
                        }

                        const rect = thumbnail.getBoundingClientRect();
                        this.ImagePickerPreviewBox.style.top = `${rect.top + window.scrollY}px`;
                        this.ImagePickerPreviewBox.style.left = `${rect.right + window.scrollX + 10}px`;
                        this.ImagePickerPreviewBox.style.display = 'block';

                        this.adjustPreviewPosition(rect, previewWidth);
                    }
                }, 300);
            };

            const handleMouseOut = () => {
                clearTimeout(mouseoverTimeout);
                this.ImagePickerPreviewBox.style.display = 'none';
            };

            image.addEventListener('mouseover', handleMouseOver);
            image.addEventListener('mouseout', handleMouseOut);
        }

        adjustPreviewPosition(hoverRect, previewWidth) {
            const rect = this.node.getBoundingClientRect();
            const overflowRight = rect.left + parseInt(previewWidth) - window.innerWidth;
            const overflowBottom = rect.bottom - window.innerHeight;

            if (overflowRight > 0) {
                this.ImagePickerPreviewBox.style.left = `${hoverRect.left + window.scrollX - parseInt(previewWidth) - 10}px`;
            }

            if (overflowBottom > 0) {
                const currentTop = parseInt(window.getComputedStyle(this.ImagePickerPreviewBox).top, 10);
                this.ImagePickerPreviewBox.style.top = `${currentTop - overflowBottom}px`;
            }
        }

        initExistingNode() {
            this.node = this.option;
            this.option = this.picker.select.querySelector(`option[value="${this.node.dataset.value}"]`);

            const image = this.node.querySelector('img');
            const thumbnail = this.node.querySelector('div');

            thumbnail.addEventListener('click', this.clicked);
            this.setupPreviewHandler(image, thumbnail);

            return this.node;
        }

        createNode() {
            const { imgClass, imgAlt, imgWidth, imgHeight, imgSrc } = this.option.dataset;
            const image = domUtils.createElement('img', {
                className: this.classNames.imagePickerImage,
                'data-src': imgSrc,
                src: this.opts.imgPlaceholder,
                alt: imgAlt || '',
                width: imgWidth || '',
                height: imgHeight || ''
            });

            const thumbnail = domUtils.createElement('div', {
                className: this.classNames.thumbnail,
                'data-role': 'thumbnail'
            }, [image]);

            if (imgClass) {
                [this.node, image, thumbnail].forEach(el => el.classList.add(imgClass));
            }

            thumbnail.addEventListener('click', this.clicked);
            this.setupPreviewHandler(image, thumbnail);

            if (this.opts.showLabel) {
                const label = domUtils.createElement('p', {
                    style: imgWidth ? { maxWidth: `${imgWidth}px` } : {}
                }, [this.label()]);
                thumbnail.appendChild(label);
            }

            this.node = domUtils.createElement('li', {}, [thumbnail]);
            this.node.dataset.value = this.value();
            return this.node;
        }
    }

    // ==================== POPUP MANAGER ====================
    class PopupManager {
        constructor(picker) {
            this.picker = picker;
            this.opts = sanitizedOptions(picker.opts);
            this.classNames = picker.opts.classNames;
            this.tempSelections = [];
            this.originalSelections = [];
            this.selectedLetter = this.opts.texts.allLetters;
            this.popup = null;
            this.searchInput = null;
            this.selectedIndicator = null;
            this.popupFooter = null;
        }

        createPopup() {
            this.popup = domUtils.createElement('div', {
                className: this.classNames.popup,
                onclick: (e) => e.target === this.popup && this.closePopup()
            });

            const popupContent = domUtils.createElement('div', {
                className: this.classNames.popupContent
            });

            // Create header with title, search, and close button
            const popupHeader = this.createPopupHeader();
            const lettersNav = this.createLettersNavigation();
            this.selectedIndicator = domUtils.createElement('div', {
                className: this.opts.classNames.selectedIndicator
            });

            // Create popup body with image list
            const popupBody = domUtils.createElement('div', {
                className: this.classNames.popupBody
            }, [this.createImageList()]);

            // Create footer with OK button
            this.popupFooter = domUtils.createElement('div', {
                className: this.classNames.popupFooter
            }, [
                domUtils.createElement('button', {
                    className: this.classNames.okButton,
                    textContent: this.opts.texts.confirmButton,
                    onclick: () => this.applySelections()
                })
            ]);

            // Assemble popup content
            popupContent.appendChild(popupHeader);
            if(this.opts.showLettersNav)
                popupContent.appendChild(lettersNav);
            popupContent.appendChild(this.selectedIndicator);
            popupContent.appendChild(popupBody);
            popupContent.appendChild(this.popupFooter);

            this.popup.appendChild(popupContent);
            document.body.appendChild(this.popup);
        }

        createPopupHeader() {
            const popupHeader = domUtils.createElement('div', {
                className: this.classNames.popupHeader
            });

            const popupTitle = domUtils.createElement('div', {
                className: this.classNames.popupTitle,
                textContent: this.opts.texts.popupTitle
            });

            this.searchInput = domUtils.createElement('input', {
                type: 'text',
                placeholder: this.opts.texts.searchInput,
                className: this.opts.classNames.searchInput,
                oninput: (e) => this.filterPopupImages(e.target.value.trim().toLowerCase())
            });

            const searchContainer = domUtils.createElement('div', {
                className: this.opts.classNames.searchContainer
            }, [this.searchInput]);

            const closeButton = domUtils.createElement('div', {
                className: this.classNames.popupClose,
                innerHTML: '&times;',
                onclick: () => this.closePopup()
            });

            popupHeader.appendChild(popupTitle);
            popupHeader.appendChild(searchContainer);
            popupHeader.appendChild(closeButton);

            return popupHeader;
        }

        createLettersNavigation() {
            const labels = this.picker.allPickerOptions.map(option => option.label().trim());
            const firstLetters = labels
                .map(label => label ? label.charAt(0).toUpperCase() : '')
                .filter(c => c);
            const uniqueLetters = [...new Set(firstLetters)].sort();
            const letters = [this.opts.texts.allLetters, ...uniqueLetters];

            const lettersNav = domUtils.createElement('div', {
                className: this.opts.classNames.lettersNav
            });

            letters.forEach((letter, index) => {
                const letterElement = domUtils.createElement('span', {
                    className: this.opts.classNames.imagePickerLetter,
                    textContent: letter,
                    'data-role': 'letter',
                    onclick: () => this.handleLetterClick(letter)
                });

                if (letter === this.opts.texts.allLetters)
                    this.opts.classNames.lettersNavActive.split(' ').forEach(c => letterElement.classList.add(c));

                lettersNav.appendChild(letterElement);
                if (index < letters.length - 1) {
                    lettersNav.appendChild(document.createTextNode(' | '));
                }
            });

            return lettersNav;
        }

        handleLetterClick(letter) {
            const selector = '[data-role="letter"]';
            this.popup.querySelectorAll(selector)
                .forEach(el => this.opts.classNames.lettersNavActive.split(' ').forEach(c => el.classList.remove(c)));

            const letterElements = this.popup.querySelectorAll(selector);
            for (let el of letterElements) {
                if (el.textContent === letter) {
                    this.opts.classNames.lettersNavActive.split(' ').forEach(c => el.classList.add(c));
                    break;
                }
            }

            this.selectedLetter = letter === this.opts.texts.allLetters ? this.opts.texts.allLetters : letter;
            const currentSearchText = this.searchInput.value.trim().toLowerCase();
            this.filterPopupImages(currentSearchText);
        }

        createImageList() {
            const imageList = domUtils.createElement('ul', {
                className: this.classNames.popupSelector
            });

            this.picker.allPickerOptions.forEach(option => {
                if (option.hasImage()) {
                    const clonedNode = option.node.cloneNode(true);
                    clonedNode.style.display = 'block';
                    clonedNode.dataset.label = option.label();

                    const thumbnail = clonedNode.querySelector('[data-role="thumbnail"]');
                    const image = clonedNode.querySelector('[data-role="image-picker-image"]');

                    if (option.isSelected()) {
                        const classes = this.classNames.selected.split(' ');
                        classes.forEach(c => thumbnail.classList.add(c));
                    }

                    thumbnail.addEventListener('click', () => this.handleThumbnailClick(option, thumbnail));
                    option.setupPreviewHandler(image, thumbnail);
                    imageList.appendChild(clonedNode);
                }
            });

            return imageList;
        }

        handleThumbnailClick(option, thumbnail) {
            const value = option.value();

            if (this.picker.opts.limit && this.tempSelections.length >= this.picker.opts.limit &&
                !this.tempSelections.includes(value)) {
                if (this.picker.opts.limit_reached) this.picker.opts.limit_reached.call(this.picker.select);
                return;
            }

            if (!this.picker.multiple) {
                this.tempSelections = [value];
                this.updatePopupSelection();
                this.applySelections();
            } else {
                this.tempSelections = arrayUtils.toggleValue(this.tempSelections, value);
                domUtils.toggleClass(thumbnail, this.classNames.selected, this.tempSelections.includes(value));
                this.updateSelectedIndicator();
                domUtils.showElement(this.popupFooter, true);
            }
        }

        filterPopupImages(searchText) {
            if (!this.popup) return;

            const items = this.popup.querySelectorAll('li');
            items.forEach(item => {
                if (item.classList.contains(this.classNames.moreButton)) return;

                const label = (item.dataset.label || '').toLowerCase();
                const firstLetter = item.dataset.label ? item.dataset.label.charAt(0).toUpperCase() : '';

                const letterMatch = this.selectedLetter === this.opts.texts.allLetters || firstLetter === this.selectedLetter;
                const searchMatch = this.matchesSearch(label, searchText);

                item.style.display = letterMatch && searchMatch ? 'block' : 'none';
            });
        }

        matchesSearch(label, searchText) {
            if (searchText.length === 0) return true;
            if (searchText.length <= 2) return label.startsWith(searchText);
            return label.includes(searchText);
        }

        updateSelectedIndicator() {
            if (!this.selectedIndicator) return;

            this.selectedIndicator.innerHTML = '';

            const badgeContainer = domUtils.createElement('div', {
                className: this.opts.classNames.badgeContainer
            });

            this.tempSelections.forEach(value => {
                const option = this.picker.allPickerOptions.find(opt => opt.value() === value);
                if (!option) return;

                const badge = domUtils.createElement('span', {
                    className: this.opts.classNames.badge,
                    textContent: option.label()
                });

                badgeContainer.appendChild(badge);
            });

            this.selectedIndicator.appendChild(badgeContainer);
            domUtils.showElement(this.selectedIndicator, this.tempSelections.length > 0);
        }

        openPopup() {
            const currentValue = this.picker.getValue();
            this.originalSelections = this.picker.multiple ? [...currentValue] : [currentValue];
            this.tempSelections = [...this.originalSelections];

            if (!this.popup) {
                this.createPopup();
            } else {
                this.updatePopupSelection();
            }

            this.updateSelectedIndicator();
            this.selectedLetter = this.opts.texts.allLetters;
            this.searchInput.value = '';
            domUtils.showElement(this.popupFooter, false);
            domUtils.showElement(this.popup, true, true);

            document.addEventListener('keydown', this.handleEscapeKey);
        }


        updatePopupSelection() {
            if (!this.popup) return;

            const popupThumbnails = this.popup.querySelectorAll('[data-role="thumbnail"]');
            popupThumbnails.forEach(thumbnail => {
                const value = thumbnail.closest('li').dataset.value;
                this.classNames.selected.split(' ').forEach(c => thumbnail.classList.toggle(c, this.tempSelections.includes(value)));
            });
        }

        closePopup() {
            const hasChanges = !arrayUtils.areEqual(this.tempSelections, this.originalSelections);
            if (hasChanges && !confirm(this.opts.texts.confirmPopupClose)) {
                return;
            }

            domUtils.showElement(this.selectedIndicator, false);
            domUtils.showElement(this.popup, false);
            document.removeEventListener('keydown', this.handleEscapeKey);
        }

        applySelections() {
            const oldValues = this.picker.getValue();
            this.picker.setValue(this.tempSelections);

            if (!arrayUtils.areEqual(oldValues, this.tempSelections)) {
                this.picker.select.dispatchEvent(new Event('change'));
            }

            this.originalSelections = [...this.tempSelections];
            this.ensureSelectedVisibility();
            this.closePopup();
        }

        ensureSelectedVisibility() {
            const selectedValues = this.tempSelections;
            const initialLimit = this.picker.opts.initialLimit;

            this.picker.pickerOptions.forEach((option, index) => {
                const isSelected = selectedValues.includes(option.value());
                const isWithinInitialLimit = index <= initialLimit;

                option.node.style.display = (isSelected || isWithinInitialLimit) ? 'block' : 'none';
            });

            if (this.picker.opts.showMoreButton) {
                const hasHiddenOptions = this.picker.pickerOptions.some((opt, idx) =>
                    idx >= initialLimit && opt.node.style.display === 'none' && !selectedValues.includes(opt.value())
                );
                const moreButton = this.picker.picker.querySelector('[data-role="more-button"]');
                if (moreButton) {
                    domUtils.showElement(moreButton, hasHiddenOptions, true);
                }
            }
        }

        handleEscapeKey = (event) => {
            if (event.key === 'Escape') this.closePopup();
        }

        destroy() {
            if (this.popup) {
                this.popup.remove();
                this.popup = null;
            }
            document.removeEventListener('keydown', this.handleEscapeKey);
        }
    }

    // ==================== MAIN IMAGE PICKER ====================
    class ImagePicker {
        constructor(selectElement, opts = {}) {
            this.opts = sanitizedOptions(opts);
            this.classNames = this.opts.classNames;
            this.select = selectElement;
            this.multiple = this.select.hasAttribute("multiple");
            this.popupManager = new PopupManager(this);

            this.syncPickerWithSelect = this.syncPickerWithSelect.bind(this);

            if (this.select.dataset.limit != null) {
                this.opts.limit = parseInt(this.select.dataset.limit);
            }

            this.buildAndAppendPicker();
        }

        setValue(value) {
            if (this.multiple) {
                if (Array.isArray(value)) {
                    Array.from(this.select.options).forEach(option => {
                        option.selected = value.includes(option.value);
                    });
                }
            } else {
                this.select.value = value;
            }
        }

        getValue() {
            if (this.multiple) {
                return Array.from(this.select.selectedOptions).map(option => option.value);
            } else {
                return this.select.value;
            }
        }

        destroy() {
            this.pickerOptions.forEach(option => option.destroy());
            this.picker?.remove();
            this.popupManager.destroy();

            this.select.removeEventListener("change", this.syncPickerWithSelect);
            this.select.removeAttribute("data-picker");
            this.select.style.display = "block";
            return this.select;
        }

        buildAndAppendPicker() {
            if (this.opts.hideSelect) {
                this.select.style.display = 'none';
            }

            this.select.addEventListener("change", this.syncPickerWithSelect);

            if (this.picker) {
                this.picker.remove();
            }

            if (this.opts.pickerId) {
                this.initExistsPicker(this.opts.pickerId);
            } else {
                this.createPicker();
                this.select.parentNode.insertBefore(this.picker, this.select.nextSibling);
            }

            if (this.opts.showMoreButton && this.pickerOptions.length > this.opts.initialLimit) {
                this.createMoreButton();
            }

            return this.syncPickerWithSelect();
        }

        syncPickerWithSelect() {
            this.pickerOptions.forEach(option => {
                if (option.isSelected()) {
                    option.markAsSelected();
                } else {
                    option.unmarkAsSelected();
                }
            });
        }

        initExistsPicker(id) {
            this.picker = document.getElementById(id);
            this.pickerOptions = [];
            this.allPickerOptions = [];
            this.parseExistsOptions();

            return this.picker;
        }

        parseExistsOptions() {
            let emptyOption = this.select.querySelector('option[value=""]');

            if (emptyOption) {
                let option = new ImagePickerOption(emptyOption, this, this.opts);
                this.pickerOptions.push(option);
                this.allPickerOptions.push(option);
            }

            this.picker.querySelectorAll('li').forEach(li => {
                let option = new ImagePickerOption(li, this, this.opts);
                this.pickerOptions.push(option);
                this.allPickerOptions.push(option);
            });
        }

        createPicker() {
            this.picker = domUtils.createElement('ul', {
                className: this.classNames.pickerSelector
            });

            this.pickerOptions = [];
            this.allPickerOptions = [];
            this.parseOptions();

            if (this.opts.initialLimit && this.opts.initialLimit < this.pickerOptions.length) {
                const liElements = this.picker.querySelectorAll('li');
                for (let i = this.opts.initialLimit; i < liElements.length; i++) {
                    liElements[i].style.display = 'none';
                }
            }

            return this.picker;
        }

        parseOptions() {
            let count = 0;

            Array.from(this.select.children).forEach(child => {
                if (child.tagName === 'OPTION') {
                    const option = new ImagePickerOption(child, this, this.opts);
                    this.pickerOptions.push(option);
                    this.allPickerOptions.push(option);

                    if (option.hasImage()) {
                        if (this.opts.initialLimit && count >= this.opts.initialLimit) {
                            option.node.style.display = 'none';
                        }

                        this.picker.appendChild(option.node);
                        count++;
                    }
                }
            });
        }

        createMoreButton() {
            const moreButtonLi = domUtils.createElement('li', {
                className: this.classNames.moreButton,
                'data-role': 'more-button',
            }, [
                domUtils.createElement('div', {
                    className: this.classNames.moreBtn,
                    textContent: this.opts.texts.moreButton,
                    onclick: () => this.popupManager.openPopup()
                })
            ]);

            this.picker.appendChild(moreButtonLi);
        }

        hasImplicitBlanks() {
            return this.pickerOptions.some(option => option.isBlank() && !option.hasImage());
        }

        selectedValues() {
            return this.multiple ? (this.getValue() || []) : [this.getValue()];
        }

        toggle(imagepickerOption, originalEvent) {
            const oldValues = this.selectedValues();
            const selectedValue = imagepickerOption.value().toString();
            let newValues;

            if (this.multiple) {
                if (this.selectedValues().includes(selectedValue)) {
                    newValues = arrayUtils.toggleValue(this.selectedValues(), selectedValue);
                } else {
                    if (this.opts.limit != null && this.selectedValues().length >= this.opts.limit) {
                        if (this.opts.limit_reached != null) this.opts.limit_reached.call(this.select);
                        return;
                    }
                    newValues = [...this.selectedValues(), selectedValue];
                }
            } else {
                newValues = this.hasImplicitBlanks() && imagepickerOption.isSelected()
                    ? [""]
                    : [selectedValue];
            }

            this.setValue(newValues);

            if (!arrayUtils.areEqual(oldValues, this.selectedValues())) {
                this.select.dispatchEvent(new Event('change'));
                if (this.opts.changed != null) {
                    return this.opts.changed.call(this.select, oldValues, this.selectedValues(), originalEvent);
                }
            }
        }
    }

    // ==================== LAZY LOADING OBSERVERS ====================
    const lazyImageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                if (img.dataset.src) {
                    img.src = img.dataset.src;
                    lazyImageObserver.unobserve(img);
                }
            }
        });
    });

    const mutationObserver = new MutationObserver(mutations => {
        mutations.forEach(mutation => {
            mutation.addedNodes.forEach(node => {
                if (node.nodeType === Node.ELEMENT_NODE) {
                    const images = node.querySelectorAll('img[data-src]');
                    images.forEach(img => lazyImageObserver.observe(img));
                    if (node.matches('img[data-src]')) {
                        lazyImageObserver.observe(node);
                    }
                }
            });
        });
    });

    mutationObserver.observe(document.body, {
        childList: true,
        subtree: true
    });

    // Observe existing images on initial load
    document.querySelectorAll('img[data-src]').forEach(img => {
        lazyImageObserver.observe(img);
    });


    // ==================== MAIN EXPORT ====================
    window.mmWebformsImagePicker = {
        data: {},
        imagepicker: function imagepicker(select, opts) {
            if (this.data[select.id]) {
                this.data[select.id].destroy();
            }

            this.data[select.id] = new ImagePicker(select, sanitizedOptions(opts));
            if (opts.initialized != null) {
                return opts.initialized.call(this.data[select.id]);
            }
        },
        component: 'imagePicker'
    };

    return window.mmWebformsImagePicker;
}));