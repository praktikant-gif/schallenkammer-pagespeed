'use strict';
(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.rating = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    function Rating(select, options) {
        const defaults = {
            readonly: false,
            allowEmpty: false,
            emptyValue: '',
            initialValue: null,
            maxValue: 5,
            triggerChange: true,
            showValue: false,
            selectClass: 'mm-rating-select',
            wrapperClass: 'mm-rating-wrapper',
            ratingContainerClass: 'mm-rating-container',
            activeClass: 'mm-rating-active',
            selectedClass: 'mm-rating-selected',
            currentClass: 'mm-rating-current',
        }

        this.select = select;
        this.options = Object.assign({}, defaults, options);
        return this.init();
    }

    Rating.prototype.setupObserver = function() {
        if (!this.select) return;

        const form = this.select.closest('form');
        if (!form) return;

        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'value') {
                    const newValue = this.select.value;
                    if (newValue === this.options.emptyValue || newValue === '') {
                        this.resetToInitialValue();
                    }
                }
            });
        });

        observer.observe(this.select, { attributes: true });

        form.addEventListener('reset', () => {
            this.resetToInitialValue();
        });
    };

    Rating.prototype.resetToInitialValue = function() {
        const initialValue = this.options.initialValue ? parseInt(this.options.initialValue) : this.options.emptyValue;
        this.setValue(initialValue);
        this.updateUI();
    };

    Rating.prototype.updateUI = function() {
        if (!this.container) return;

        this.container.querySelectorAll('li').forEach((el) => {
            if (el.dataset.value <= this.value) {
                el.classList.add(this.options.selectedClass);
            } else {
                el.classList.remove(this.options.selectedClass);
            }
            el.classList.remove(this.options.currentClass);
        });

        const currentElement = this.container.querySelector(`li[data-value="${this.value}"]`);
        if (currentElement) {
            currentElement.classList.add(this.options.currentClass);
        }
    };

    Rating.prototype.init = function () {
        if (!this.select || this.select.tagName !== 'SELECT') {
            console.error('Invalid select element');
            return;
        }
        if (!this.select.classList.contains(this.options.selectClass)) {
            this.select.classList.add(this.options.selectClass);
        }
        if (this.options.initialValue) {
            this.value = parseInt(this.options.initialValue);
        }
        this.wrap();
        this.addOptions();
        this.setupObserver();
    }

    Rating.prototype.wrap = function () {
        const wrapper = document.createElement('div');
        if (this.options.wrapperClass) {
            wrapper.classList.add(this.options.wrapperClass);
        }
        this.select.parentNode.insertBefore(wrapper, this.select);
        wrapper.appendChild(this.select);
        this.wrapper = wrapper;
    }

    Rating.prototype.unwrap = function () {
        if (!this.wrapper) {
            return;
        }
        this.wrapper.parentNode.insertBefore(this.select, this.wrapper);
        this.wrapper.remove();
        this.wrapper = void 0;
        this.container = void 0;
    }

    Rating.prototype.addOptions = function () {
        if (!this.wrapper) {
            return;
        }
        if (!this.container) {
            const container = document.createElement('ul');
            container.classList.add(this.options.ratingContainerClass);
            this.wrapper.appendChild(container);
            this.container = container;
        }
        if (this.options.allowEmpty) {
            this.addOption(this.options.emptyValue);
        }
        for (let i = 1; i <= parseInt(this.options.maxValue); i++) {
            this.addOption(i);
            this.addElement(i);
        }
    }

    Rating.prototype.addOption = function (value) {
        const option = document.createElement('option');
        option.value = value;
        option.innerHTML = value;
        if (value === this.value) {
            option.selected = true;
        }
        this.select.appendChild(option);
    }

    Rating.prototype.addElement = function (value) {
        const li = document.createElement('li');
        li.dataset.value = value;
        if (this.options.showValue) {
            li.innerHTML = value;
        }
        if (value === this.value) {
            li.classList.add(this.options.currentClass);
        }
        if (parseInt(value) <= this.value) {
            li.classList.add(this.options.selectedClass);
        }
        this.container.appendChild(li);

        if (this.options.readonly) {
            return;
        }

        li.addEventListener('mouseover', (e) => {
            const value = parseInt(e.target.dataset.value);
            this.container.querySelectorAll('li').forEach((el) => {
                if (el.dataset.value <= value) {
                    if (!el.classList.contains(this.options.activeClass)) {
                        el.classList.add(this.options.activeClass);
                    }
                } else {
                    el.classList.remove(this.options.activeClass);
                }
            });
        });
        li.addEventListener('mouseleave', (e) => {
            this.container.querySelectorAll('li').forEach((el) => {
                el.classList.remove(this.options.activeClass);
            });
        })
        li.addEventListener('click', (e) => {
            const value = parseInt(e.target.dataset.value);
            if (this.value === value) {
                if (this.options.allowEmpty) {
                    this.clear();
                }
            } else {
                this.setValue(value);
            }
            this.container.querySelectorAll('li').forEach((el) => {
                if (el.dataset.value <= this.value) {
                    if (!el.classList.contains(this.options.selectedClass)) {
                        el.classList.add(this.options.selectedClass);
                    }
                } else {
                    el.classList.remove(this.options.selectedClass);
                }
                el.classList.remove(this.options.currentClass);
                el.classList.remove(this.options.activeClass);
            });
            if (!e.target.classList.contains(this.options.currentClass)) {
                e.target.classList.add(this.options.currentClass);
            }
        })
    }

    Rating.prototype.setValue = function (value) {
        this.value = value;
        this.select.value = value;
        this.updateUI();
        if (this.options.triggerChange) {
            this.select.dispatchEvent(new Event('change'));
        }
    }

    Rating.prototype.clear = function () {
        this.value = this.options.emptyValue;
        this.select.value = this.options.emptyValue;
        if (this.options.triggerChange) {
            this.select.dispatchEvent(new Event('change'));
        }
    }

    return Rating;
}));
