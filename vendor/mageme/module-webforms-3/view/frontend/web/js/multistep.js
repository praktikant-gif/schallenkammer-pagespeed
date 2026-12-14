(() => {
    function mmWebformsMultistep(element, config) {
        const options = Object.assign({
            startAt: 0,
            showBackButton: true,
            showFooterButtons: true,
            onInit: () => {
            },
            onDestroy: () => {
            },
            onFinish: () => {
            },
            onChange: async function onChange() {
                return true;
            },
            stepSelector: '.step-steps > li',
            contentSelector: '.step-content > .step-tab-panel',
            footerSelector: '.step-footer',
            buttonSelector: 'button',
            activeClass: 'active',
            logicClass: 'mm-logic-hidden',
            doneClass: 'done',
            errorClass: 'error'
        }, config || {});

        return {
            el: element,

            stepSelector: options.stepSelector,

            footerSelector: options.footerSelector,

            contentSelector: options.contentSelector,

            init() {
                const self = this;

                this.hook('onInit');

                // step click event
                this.el.querySelectorAll(this.stepSelector).forEach(el => {
                    let stepEl = el;
                    stepEl.addEventListener('click', (e) => {
                        e.preventDefault();
                        const nextStep = self.indexInParent(stepEl);
                        const stepIndex = self.getStepIndex();
                        self.setActiveStep(stepIndex, nextStep);
                    })
                });

                // button click event
                this.el.querySelectorAll(this.footerSelector).forEach(el => el.addEventListener('click', (e) => {
                    e.preventDefault();
                    const statusAction = e.target.getAttribute('data-direction');
                    self.setAction(statusAction);
                }));

                // set default step
                this.setActiveStep(0, options.startAt, true);

                this.setFooterButtons();

                // show footer buttons
                if (!options.showFooterButtons) {
                    this.hideFooterButtons();
                    this.setFooterButtons = () => {
                    };
                }
                this.push(self);
                document.dispatchEvent(new CustomEvent('multistep_loaded' + options.uid));
            },

            hook(hookName) {
                if (options[hookName] !== undefined) {
                    options[hookName].call(this.el);
                }
            },

            indexInParent(node) {
                const children = node.parentNode.childNodes;
                let num = 0;
                for (let i = 0; i < children.length; i++) {
                    if (children[i] === node) return num;
                    if (children[i].nodeType === 1) num++;
                }
                return -1;
            },

            getStepIndex() {
                const node = this.el.querySelector(this.stepSelector + '.' + options.activeClass);
                return node ? this.indexInParent(node) : 0;
            },

            getMaxStepIndex() {
                return this.el.querySelectorAll(this.stepSelector).length - 1;
            },

            getStepDirection(stepIndex, newIndex) {
                let direction = 'none';
                if (newIndex < stepIndex) {
                    direction = 'backward';
                } else if (newIndex > stepIndex) {
                    direction = 'forward';
                }
                return direction;
            },

            setShowStep(idx, removeClass, addClass = '') {
                const $targetStep = this.el.querySelectorAll(this.stepSelector)[idx];
                if (removeClass)
                    removeClass.split(' ').map(item => $targetStep.classList.remove(item));
                if (addClass)
                    addClass.split(' ').map(item => $targetStep.classList.add(item));
                let $tabContent = this.el.querySelectorAll(this.contentSelector);
                $tabContent.forEach(tab => tab.classList.remove(options.activeClass));
                $tabContent[idx].classList.add(options.activeClass);
            },

            async setActiveStep(currentIndex, newIndex, init = false) {
                if (newIndex !== currentIndex || init) {
                    const conditionDirection = (newIndex > currentIndex)
                        ? (start) => start <= newIndex
                        : (start) => start >= newIndex;

                    const conditionIncrementOrDecrement = (newIndex > currentIndex)
                        ? (start) => {
                            let s = start;
                            s += 1;
                            return s;
                        }
                        : (start) => {
                            let s = start;
                            s -= 1;
                            return s;
                        };

                    let i = currentIndex;

                    const self = this;

                    while (conditionDirection(i)) {
                        const stepDirection = this.getStepDirection(i, newIndex);

                        if (i === newIndex) {
                            this.setShowStep(i, options.doneClass, options.activeClass);
                        } else {
                            const checkDone = stepDirection === 'forward' && options.doneClass;
                            this.setShowStep(i, options.activeClass + ' ' + options.errorClass + ' ' + options.doneClass, checkDone);
                        }
                        let validStep = false;
                        await options.onChange(i, newIndex, stepDirection).then(()=>{validStep = true}).catch(er => {validStep = false});
                        if (!validStep) {
                            this.setShowStep(i, options.doneClass, options.activeClass + ' ' + options.errorClass);
                            i = newIndex;
                        }
                        i = conditionIncrementOrDecrement(i);
                    }
                    let fieldset = this.el.querySelector(this.contentSelector + '.' + options.activeClass + '>fieldset')
                    if (fieldset.style.display === 'none' || fieldset.classList.contains(options.logicClass)) {
                        this.getStepDirection(currentIndex, newIndex) === 'forward' ? this.next() : this.prev();
                    }

                    this.setFooterButtons();

                }
            },

            setFooterButtons() {
                const stepIndex = this.getStepIndex();
                const maxIndex = this.getMaxStepIndex();
                const $footer = this.el.querySelector(options.footerSelector);

                if (stepIndex === 0) {
                    $footer.querySelector('button[data-direction="prev"]').style.display = 'none';
                }

                if (stepIndex > 0 && options.showBackButton) {
                    $footer.querySelector('button[data-direction="prev"]').style.display = 'block';
                }

                if (maxIndex === stepIndex) {
                    $footer.querySelector('button[data-direction="prev"]').style.display = 'block';
                    $footer.querySelector('button[data-direction="next"]').style.display = 'none';
                    $footer.querySelector('button[data-direction="finish"]').style.display = 'block';
                } else {
                    $footer.querySelector('button[data-direction="next"]').style.display = 'block';
                    $footer.querySelector('button[data-direction="finish"]').style.display = 'none';
                }

                if (!options.showBackButton) {
                    $footer.querySelector('button[data-direction="prev"]').style.display = 'none';
                }
            },

            setAction(action) {
                const stepIndex = this.getStepIndex();
                let nextStep = stepIndex;
                if (action === 'prev') {
                    nextStep -= 1;
                }
                if (action === 'next') {
                    nextStep += 1;
                }
                if (action === 'finish') {
                    const validStep = options.onChange(stepIndex, nextStep, 'forward');
                    if (validStep) {
                        this.hook('onFinish');
                    } else {
                        this.setShowStep(stepIndex, '', options.errorClass);
                    }
                } else {
                    this.setActiveStep(stepIndex, nextStep);
                }
            },

            setStepIndex(idx) {
                const maxIndex = this.getMaxStepIndex();
                if (idx <= maxIndex) {
                    const stepIndex = this.getStepIndex();
                    this.setActiveStep(stepIndex, idx);
                }
            },

            next() {
                const stepIndex = this.getStepIndex();
                const maxIndex = this.getMaxStepIndex();
                return maxIndex === stepIndex ? this.setAction('finish') : this.setAction('next');
            },

            prev() {
                const stepIndex = this.getStepIndex();
                return stepIndex !== 0 && this.setAction('prev');
            },

            finish() {
                this.hook('onFinish');
            },

            hideFooterButtons() {
                this.el.querySelector(options.footerSelector).style.display = 'none';
            },

            push(steps) {
                if (!window.mmSteps) {
                    window.mmSteps = {}
                }
                window.mmSteps[options.uid] = steps;
            }
        }
    }

    window.mmWebformsMultistep = mmWebformsMultistep;
})();
