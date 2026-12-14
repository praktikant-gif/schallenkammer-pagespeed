'use strict';

(() => {
    const domUtils = {
        createElement(tag, attrs = {}, children = []) {
            const element = document.createElement(tag);

            Object.entries(attrs).forEach(([key, value]) => {
                if (key === 'className') {
                    this.addMultipleClasses(element, value);
                } else if (key === 'style' && typeof value === 'object') {
                    Object.assign(element.style, value);
                } else if (key.startsWith('on') && typeof value === 'function') {
                    element.addEventListener(key.substring(2).toLowerCase(), value);
                } else if (key === 'textContent') {
                    element.textContent = value;
                } else if (key === 'innerHTML') {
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

        // Helper method to add multiple classes
        addMultipleClasses(element, classNames) {
            if (classNames) {
                const classes = classNames.split(' ').filter(cls => cls.trim());
                classes.forEach(cls => element.classList.add(cls));
            }
        },

        // Helper method to check if element has all classes
        hasAllClasses(element, classNames) {
            if (!classNames) return true;
            const classes = classNames.split(' ').filter(cls => cls.trim());
            return classes.every(cls => element.classList.contains(cls));
        },

        toggleClass(element, className, condition) {
            className.split(' ').forEach(c => element.classList.toggle(c, condition));
        },

        showElement(element, show = true, flex = false) {
            element.style.display = show ? (flex ? 'flex' : 'block') : 'none';
        },

        querySelector(selector, parent = document) {
            return parent.querySelector(selector);
        },

        querySelectorAll(selector, parent = document) {
            return parent.querySelectorAll(selector);
        }
    };

    class DynamicGrid {
        constructor(options = {}) {
            const defaults = {
                columns: [],
                startRows: 1,
                minRows: 0,
                maxRows: 0,
                value: '',
                uid: '',
                fieldId: '',
                fieldName: '',
                field: null,
                containerId: '',
                container: null,
                autoUpdate: false,
                table: null,
                texts: {
                    addButton: 'Add Item',
                    removeButton: 'Remove',
                    actionsColumn: 'Actions',
                    quantityIncrement: '+',
                    quantityDecrement: '−'
                },
                // Data attributes for selection (internal use)
                selectors: {
                    container: 'data-mm-grid-container',
                    table: 'data-mm-grid-table',
                    row: 'data-mm-grid-row',
                    addButton: 'data-mm-grid-add-btn',
                    removeButton: 'data-mm-grid-remove-btn',
                    group: 'data-mm-grid-group',
                    fieldWrapper: 'data-mm-grid-field',
                    messageContainer: 'data-mm-grid-messages',
                    radioGroup: 'data-mm-grid-radio-group',
                    radioField: 'data-mm-grid-radio-field',
                    checkboxGroup: 'data-mm-grid-checkbox-group',
                    checkboxField: 'data-mm-grid-checkbox-field',
                    qtyGroup: 'data-mm-grid-qty-group',
                    qtyInput: 'data-mm-grid-qty-input',
                    qtyButton: 'data-mm-grid-qty-btn',
                    select: 'data-mm-grid-select',
                    text: 'data-mm-grid-text'
                },
                classNames: {
                    container: 'mm-dynamic-grid',
                    addButton: 'add-item-btn',
                    removeButton: 'remove-item-btn',
                    table: 'dynamic-grid',
                    header: '',
                    row: 'dynamic-grid-item',
                    cell: '',
                    group: 'dynamic-grid-group',
                    fieldWrapper: 'field field-reserved',
                    messageContainer: 'field-messages',
                    requiredHeader: 'required',
                    radioGroup: 'dynamic-grid-radio-group',
                    radioField: '',
                    radioInput: 'dynamic-grid-radio-input',
                    radioLabel: 'dynamic-grid-radio-label',
                    checkboxGroup: 'dynamic-grid-checkbox-group',
                    checkboxField: '',
                    checkboxInput: 'dynamic-grid-checkbox-input',
                    checkboxLabel: 'dynamic-grid-checkbox-label',
                    qtyGroup: 'dynamic-grid-qty-group',
                    qtyInput: 'dynamic-grid-qty-input',
                    qtyButton: 'dynamic-grid-qty-btn',
                    select: 'dynamic-grid-select',
                    text: 'dynamic-grid-text'
                },
                validation: {
                    requiredPattern: "{'required-entry':true}",
                    requiredPatternGroup: "{'validate-one-required-by-name':true}"
                }
            };

            // Deep merge options with defaults
            this.mergeDeep(this, defaults, options);
            this.nextIndex = 0;
            return this.init();
        }

        // Helper method for deep merging objects
        mergeDeep(target, ...sources) {
            if (!sources.length) return target;
            const source = sources.shift();

            if (this.isObject(target) && this.isObject(source)) {
                for (const key in source) {
                    if (this.isObject(source[key])) {
                        if (!target[key]) Object.assign(target, { [key]: {} });
                        this.mergeDeep(target[key], source[key]);
                    } else {
                        Object.assign(target, { [key]: source[key] });
                    }
                }
            }

            return this.mergeDeep(target, ...sources);
        }

        isObject(item) {
            return item && typeof item === 'object' && !Array.isArray(item);
        }

        init() {
            this.nextIndex = 0;

            if (!this.fieldId) {
                console.error('No field ID');
                return this;
            }

            this.field = document.getElementById(this.fieldId);
            if (!this.field) {
                console.error('Field not found');
                return this;
            }

            if (this.containerId) {
                this.container = document.getElementById(this.containerId);
            }

            if (!this.container && this.field.parentNode) {
                this.container = this.field.parentNode;
            }

            if (!this.container) {
                console.error('Container element not found');
                return this;
            }

            // Set container selector attribute and classes
            this.container.setAttribute(this.selectors.container, '');
            if (!domUtils.hasAllClasses(this.container, this.classNames.container)) {
                domUtils.addMultipleClasses(this.container, this.classNames.container);
            }

            if (this.minRows && this.startRows < this.minRows) {
                this.startRows = this.minRows;
            }

            if (this.maxRows && this.startRows > this.maxRows) {
                this.startRows = this.maxRows;
            }

            this.createTable();

            if (this.field.form) {
                this.field.form.addEventListener('submit', () => this.updateField());
            }

            window.addEventListener('pagehide', () => this.updateField());

            if (this.autoUpdate) {
                this.container.addEventListener('focusout', () => this.updateField());
            }

            this.field.mmDynamicGrid = this;
            return this;
        }

        // Helper method to check if a column is required
        isColumnRequired(column) {
            return column.required === true || column.required === 1 || column.required === "1";
        }

        triggerValidation() {
            // Update the hidden field first
            this.updateField();

            if (this.field && this.field.form) {
                // Dispatch input event to trigger validation
                this.field.dispatchEvent(new Event('input', { bubbles: true }));
                this.field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        createFieldWrapper(elementOrInput, uniqueId) {
            const wrapper = domUtils.createElement('div', {
                className: this.classNames.fieldWrapper,
                [this.selectors.fieldWrapper]: ''
            });

            const messageContainer = domUtils.createElement('div', {
                className: this.classNames.messageContainer,
                id: `messages-${uniqueId}`,
                [this.selectors.messageContainer]: ''
            });

            // Find all input/select elements that need validation
            let inputsToValidate = [];

            if (elementOrInput.tagName === 'INPUT' || elementOrInput.tagName === 'SELECT') {
                inputsToValidate = [elementOrInput];
            } else {
                inputsToValidate = domUtils.querySelectorAll('input, select', elementOrInput);
            }

            // Set the data attribute and add change listeners
            inputsToValidate.forEach(input => {
                input.setAttribute('data-validation-container', `#messages-${uniqueId}`);

                // Add change listener to trigger main field validation
                input.addEventListener('change', () => {
                    setTimeout(() => this.triggerValidation(), 0);
                });
                input.addEventListener('input', () => {
                    setTimeout(() => this.triggerValidation(), 0);
                });
            });

            wrapper.appendChild(elementOrInput);
            wrapper.appendChild(messageContainer);

            return wrapper;
        }

        // Generate unique ID for each field
        generateUniqueId() {
            return `grid-field-${this.uid}-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;
        }

        createTable() {
            if (this.table) {
                this.table.table.remove();
                this.table.addBtn.remove();
                this.table = {};
            }

            // Create table structure
            const table = domUtils.createElement('table', {
                className: this.classNames.table,
                [this.selectors.table]: ''
            });
            const thead = domUtils.createElement('thead');
            const tbody = domUtils.createElement('tbody');

            // Create header row
            const headerRow = domUtils.createElement('tr');

            // Add column headers
            this.columns.forEach(column => {
                const thClass = this.isColumnRequired(column) ? this.classNames.requiredHeader + ' ' +  this.classNames.header : this.classNames.header;
                const th = domUtils.createElement('th', {
                    textContent: column.name,
                    className: thClass
                });
                headerRow.appendChild(th);
            });

            // Add actions header
            const actionsTh = domUtils.createElement('th', {
                textContent: this.texts.actionsColumn,
                className: this.classNames.header
            });
            headerRow.appendChild(actionsTh);

            thead.appendChild(headerRow);
            table.appendChild(thead);
            table.appendChild(tbody);

            // Create add button
            const addRowButton = domUtils.createElement('button', {
                type: 'button',
                textContent: this.texts.addButton,
                className: this.classNames.addButton,
                [this.selectors.addButton]: '',
                onclick: () => this.addRow()
            });

            this.container.appendChild(table);
            this.container.appendChild(addRowButton);

            this.table = { table, head: thead, body: tbody, addBtn: addRowButton };

            // Set up row change handler
            this.table.table.addEventListener('rowschanged', () => {
                const rows = this.getRowsCount();

                domUtils.showElement(this.table.addBtn, !this.maxRows || rows < this.maxRows);

                const removeButtons = domUtils.querySelectorAll(`[${this.selectors.removeButton}]`, this.table.body);
                const shouldDisable = this.minRows && rows <= this.minRows;

                removeButtons.forEach(btn => {
                    btn.disabled = shouldDisable;
                });

                if (this.autoUpdate) {
                    this.updateField();
                }
            });

            if (this.value) {
                this.setValue(this.value);
            } else {
                for (let i = 0; i < this.startRows; i++) {
                    this.addRow();
                }
            }
        }

        addRow(rowValue = {}) {
            // Use the tracked index instead of row count
            const index = this.nextIndex++;

            const row = domUtils.createElement('tr', {
                className: this.classNames.row,
                [this.selectors.row]: ''
            });

            // Add cells based on config
            this.columns.forEach(column => {
                const cell = domUtils.createElement('td',{
                    className: this.classNames.cell
                });
                // Add data-label for mobile styling
                cell.setAttribute('data-label', column.name);

                const inputName = `field_${this.fieldName}[${column.code}][${index}]`;
                const rowField = this.createFieldByType(inputName, column, rowValue);

                cell.appendChild(rowField);
                row.appendChild(cell);
            });

            // Add remove button cell
            const removeButton = domUtils.createElement('button', {
                type: 'button',
                textContent: this.texts.removeButton,
                className: this.classNames.removeButton,
                [this.selectors.removeButton]: '',
                onclick: () => {
                    row.remove();
                    this.table.table.dispatchEvent(new CustomEvent('rowschanged'));
                }
            });
            const wrapper = domUtils.createElement('div', {
                className: this.classNames.fieldWrapper
            },[removeButton]);

            const actionCell = domUtils.createElement('td', {
                className: this.classNames.cell
            }, [wrapper]);
            row.appendChild(actionCell);

            this.table.body.appendChild(row);
            this.table.table.dispatchEvent(new CustomEvent('rowschanged'));
        }

        createFieldByType(inputName, column, rowValue) {
            const fieldTypeMap = {
                select: () => this.createSelect(inputName, column, rowValue),
                quantity: () => this.createQty(inputName, column, rowValue),
                radio: () => column.options ? this.createRadioGroup(inputName, column, rowValue) : this.createText(inputName, column, rowValue),
                checkbox: () => column.options ? this.createCheckboxGroup(inputName, column, rowValue) : this.createText(inputName, column, rowValue)
            };

            return (fieldTypeMap[column.type] || (() => this.createText(inputName, column, rowValue)))();
        }

        getRowsCount() {
            return domUtils.querySelectorAll(`[${this.selectors.row}]`, this.table.body).length;
        }

        getValue() {
            const rows = domUtils.querySelectorAll(`[${this.selectors.row}]`, this.table.body);

            return Array.from(rows).map(row => {
                const rowData = {};

                // Get values from inputs
                const inputs = domUtils.querySelectorAll('select, input[type=text], input[type=number], textarea', row);
                inputs.forEach(input => {
                    if (input.dataset.column) {
                        rowData[input.dataset.column] = input.value;
                    }
                });

                // Get values from radio/checkbox groups
                const groups = domUtils.querySelectorAll(`[${this.selectors.radioGroup}], [${this.selectors.checkboxGroup}]`, row);
                groups.forEach(group => {
                    const { column } = group.dataset;

                    if (group.hasAttribute(this.selectors.radioGroup)) {
                        const checkedRadio = domUtils.querySelector('input:checked', group);
                        if (checkedRadio) {
                            rowData[column] = checkedRadio.value;
                        }
                    } else if (group.hasAttribute(this.selectors.checkboxGroup)) {
                        const checkedBoxes = domUtils.querySelectorAll('input:checked', group);
                        rowData[column] = Array.from(checkedBoxes).map(input => input.value).join(',');
                    }
                });

                return rowData;
            });
        }

        setValue(value) {
            if (typeof value === 'string') {
                if (!value) {
                    this.clear();
                    if (this.minRows) {
                        for (let i = 0; i < this.minRows; i++) {
                            this.addRow();
                        }
                    }
                    return this;
                }
                value = JSON.parse(value);
            }

            if (!Array.isArray(value)) {
                console.error("Wrong value format");
                return this;
            }

            // Ensure minimum rows
            if (this.minRows) {
                while (value.length < this.minRows) {
                    value.push({});
                }
            }

            // Ensure maximum rows
            if (this.maxRows) {
                value = value.slice(0, this.maxRows);
            }

            this.clear();
            // Reset index counter when setting new value
            this.nextIndex = 0;
            value.forEach(rowVal => this.addRow(rowVal));
            return this;
        }

        clear() {
            this.table.body.innerHTML = '';
            this.nextIndex = 0;
        }

        updateField() {
            const val = this.getValue();
            this.field.value = val.length ? JSON.stringify(val) : "";
        }

        createText(inputName, column, rowValue) {
            const uniqueId = this.generateUniqueId();
            const attrs = {
                type: column.type || 'text',
                className: this.classNames.text,
                name: inputName,
                id: uniqueId,
                [this.selectors.text]: ''
            };

            // Only add validation if column is required
            if (this.isColumnRequired(column)) {
                attrs['data-validate'] = this.validation.requiredPattern;
                attrs['aria-required'] = 'true';
            }

            if (rowValue[column.code]) {
                attrs.value = rowValue[column.code];
            }

            const input = domUtils.createElement('input', attrs);
            input.dataset.column = column.code;
            document.dispatchEvent(new CustomEvent('webforms_field_created',{
                detail: {
                    input: input
                }
            }));

            return this.createFieldWrapper(input, uniqueId);
        }

        createQty(inputName, column, rowValue) {
            const uniqueId = this.generateUniqueId();
            const input = domUtils.createElement('input', {
                type: 'number',
                className: this.classNames.qtyInput,
                name: inputName,
                id: uniqueId,
                value: rowValue[column.code] || '',
                [this.selectors.qtyInput]: ''
            });
            document.dispatchEvent(new CustomEvent('webforms_field_created',{
                detail: {
                    input: input
                }
            }));

            // Only add validation if column is required
            if (this.isColumnRequired(column)) {
                input.setAttribute('data-validate', this.validation.requiredPattern);
                input.setAttribute('aria-required', 'true');
            }

            input.dataset.column = column.code;

            const plusBtn = domUtils.createElement('button', {
                type: 'button',
                textContent: this.texts.quantityIncrement,
                className: this.classNames.qtyButton,
                [this.selectors.qtyButton]: '',
                onclick: () => {input.value = parseInt(input.value || 0) + 1; this.updateField()}
            });

            const minusBtn = domUtils.createElement('button', {
                type: 'button',
                textContent: this.texts.quantityDecrement,
                className: this.classNames.qtyButton,
                [this.selectors.qtyButton]: '',
                onclick: () => {input.value = Math.max(parseInt(input.value || 0) - 1, 0); this.updateField()}
            });

            const qtyGroup = domUtils.createElement('div', {
                className: `${this.classNames.group} ${this.classNames.qtyGroup}`,
                [this.selectors.qtyGroup]: ''
            }, [minusBtn, input, plusBtn]);

            return this.createFieldWrapper(qtyGroup, uniqueId);
        }

        createSelect(inputName, column, rowValue) {
            const uniqueId = this.generateUniqueId();

            // Filter out empty options
            const validOptions = column.options.filter(option => option && option.trim());

            const options = validOptions.map(value =>
                domUtils.createElement('option', { value, textContent: value })
            );

            const select = domUtils.createElement('select', {
                name: inputName,
                className: this.classNames.select,
                id: uniqueId,
                [this.selectors.select]: ''
            }, options);
            document.dispatchEvent(new CustomEvent('webforms_field_created',{
                detail: {
                    input: select
                }
            }));

            // Only add validation if column is required
            if (this.isColumnRequired(column)) {
                select.setAttribute('data-validate', this.validation.requiredPattern);
                select.setAttribute('aria-required', 'true');
            }

            select.dataset.column = column.code;
            if (rowValue[column.code]) {
                select.value = rowValue[column.code];
            }

            return this.createFieldWrapper(select, uniqueId);
        }

        createRadioGroup(inputName, column, rowValue) {
            const uniqueId = this.generateUniqueId();
            const container = domUtils.createElement('div', {
                className: `${this.classNames.group} ${this.classNames.radioGroup}`,
                id: uniqueId,
                [this.selectors.radioGroup]: ''
            });
            container.dataset.column = column.code;

            // Filter out empty options and trim whitespace
            const validOptions = column.options.filter(option => option && option.trim()).map(option => option.trim());

            validOptions.forEach((value, index) => {
                const optionId = `${inputName}_${index}`;
                const isChecked = rowValue[column.code] && rowValue[column.code].trim() === value;

                const option = domUtils.createElement('input', {
                    type: 'radio',
                    className: this.classNames.radioInput,
                    name: inputName,
                    id: optionId,
                    value
                });

                // Only add validation if column is required
                if (this.isColumnRequired(column)) {
                    option.setAttribute('data-validate', this.validation.requiredPatternGroup);
                }

                // Only set checked if there's actually a matching value
                if (isChecked) {
                    option.checked = true;
                }

                const label = domUtils.createElement('label', {
                    className: this.classNames.radioLabel,
                    for: optionId,
                    textContent: value
                });

                const field = domUtils.createElement('div',{
                    className: this.classNames.radioField,
                    [this.selectors.radioField]: ''
                });
                container.appendChild(field);
                field.appendChild(option);
                field.appendChild(label);
            });

            return this.createFieldWrapper(container, uniqueId);
        }

        createCheckboxGroup(inputName, column, rowValue) {
            const uniqueId = this.generateUniqueId();
            const container = domUtils.createElement('div', {
                className: `${this.classNames.group} ${this.classNames.checkboxGroup}`,
                id: uniqueId,
                [this.selectors.checkboxGroup]: ''
            });
            container.dataset.column = column.code;

            // Parse existing values, handling empty/null cases
            const groupValue = rowValue[column.code] ?
                rowValue[column.code].split(',').map(v => v.trim()) :
                [];

            // Filter out empty options and trim whitespace
            const validOptions = column.options.filter(option => option && option.trim()).map(option => option.trim());

            validOptions.forEach((value, index) => {
                const optionId = `${inputName}_${index}`;
                const isChecked = groupValue.includes(value);

                const option = domUtils.createElement('input', {
                    type: 'checkbox',
                    className: this.classNames.checkboxInput,
                    name: `${inputName}[]`,
                    id: optionId,
                    value
                });
                document.dispatchEvent(new CustomEvent('webforms_field_created',{
                    detail: {
                        input: option
                    }
                }));

                // Only add validation if column is required
                if (this.isColumnRequired(column)) {
                    option.setAttribute('data-validate', this.validation.requiredPatternGroup);
                }

                // Only set checked if the value exists in groupValue
                if (isChecked) {
                    option.checked = true;
                }

                const label = domUtils.createElement('label', {
                    className: this.classNames.checkboxLabel,
                    for: optionId,
                    textContent: value
                });

                const field = domUtils.createElement('div',{
                    className: this.classNames.checkboxField,
                    [this.selectors.checkboxField]: ''
                });
                container.appendChild(field);
                field.appendChild(option);
                field.appendChild(label);
            });

            return this.createFieldWrapper(container, uniqueId);
        }
    }

    // Export for different module systems
    // Create the export object with component property
    window.mmWebformsDynamicGrid = {
        data: {},
        constructor: DynamicGrid,
        create: (options) => new DynamicGrid(options),
        component: 'mmDynamicGrid'
    };

    return window.mmWebformsDynamicGrid;

})();
