define(['MageMe_WebForms/js/multistep'], function () {
    function multistep(options) {
        const uid = options.uid;
        const showReview = options.showReview;
        const formId = 'webform_' + uid;
        const controls = {
            form: document.getElementById(formId),
            wizard: document.getElementById('wizard'  + uid)
        };
        function isIntersecting(el) {
            return new Promise(resolve => {
                const o = new IntersectionObserver(([entry]) => {
                    resolve(entry.intersectionRatio === 1);
                    o.disconnect();
                });
                o.observe(el);
            });
        }

        MageMe.WebForms.loadValidation().then(() => {
            return MageMe.WebForms.formValidation(controls.form, {
                fieldWrapperClassName: 'control',
                messagesWrapperClassName: 'mm-error'
            });
        }).then(validator => {
            return {
                uid: uid,
                onFinish: () => {
                    validator.validate().then(() => {
                        if (window.mmForms && window.mmForms[uid]) {
                            if (showReview) {
                                window.mmForms[uid].review();
                            } else {
                                window.mmForms[uid].submit();
                            }
                        }
                    }).catch(fields => {
                        if (!controls.wizard) {
                            console.log('No wizard');
                            return;
                        }
                        const fieldset = controls.wizard.querySelector('.form-step.active fieldset');
                        if (!fieldset || fieldset.style.display === 'none') {
                            return;
                        }
                        for (let i = 0; i < fields.length; i++) {
                            if (fieldset.querySelector('[name="' + fields[i].name + '"]')) {
                                throw new Error('jqstps');
                            }
                        }
                        if (window.mmForms && window.mmForms[uid]) {
                            if (showReview) {
                                window.mmForms[uid].review();
                            } else {
                                window.mmForms[uid].submit();
                            }
                        }
                    });
                },
                onChange: (currentIndex, newIndex, stepDirection) => {
                    if(stepDirection === 'forward') {
                        return validator.validate().then(() => {
                            isIntersecting(controls.wizard).then(result => {
                                if (!result) {
                                    window.scrollTo({top: controls.wizard.offsetTop - 20, behavior: 'smooth'});
                                }
                            });
                        }).catch(fields => {
                            if (!controls.wizard) {
                                console.log('No wizard');
                                return;
                            }
                            const fieldset = controls.wizard.querySelector('.form-step.active fieldset');
                            if (!fieldset) {
                                console.log('No fieldset');
                                return;
                            }
                            if (fieldset.style.display === 'none') {
                                return;
                            }
                            if (fieldset.classList.contains('mm-logic-hidden')) {
                                return;
                            }
                            for (let i = 0; i < fields.length; i++) {
                                if (fieldset.querySelector('[name="' + fields[i].name + '"]')) {
                                    throw new Error('jqstps');
                                }
                                const errorMessage = controls.wizard.querySelector('[data-msg-field="' + fields[i].name + '"]');
                                if (errorMessage) {
                                    errorMessage.remove();
                                }
                            }
                        });

                    } else return new Promise(async (resolve, reject) => {
                        resolve();
                    });
                },
            }
        }).then(config => {
            window.addEventListener('unhandledrejection', function(event) {
                if (event.reason.message === 'jqstps') {
                    event.preventDefault();
                }
            });
            const mmSteps = new mmWebformsMultistep(document.getElementById('wizard' + uid),config);
            mmSteps.init();
        }).catch((er) => {
            console.log(er);
        });
    }
    return multistep;
});
