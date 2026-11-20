<style>
    .admin-searchable { position: relative; }
    .admin-searchable-native {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: -1px !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        white-space: nowrap !important;
        border: 0 !important;
    }
    .admin-searchable-control {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        text-align: left;
        white-space: nowrap;
    }
    .admin-searchable-control.is-placeholder { color: #6c757d; }
    .admin-searchable-value { overflow: hidden; text-overflow: ellipsis; }
    .admin-searchable-caret { flex: 0 0 auto; font-size: .8rem; opacity: .7; }
    .admin-searchable-menu {
        display: none;
        position: absolute;
        top: calc(100% + .25rem);
        right: 0;
        bottom: auto;
        left: 0;
        max-height: 300px;
        overflow: hidden;
        padding: 0;
        z-index: 1080;
        box-shadow: 0 .75rem 1.5rem rgba(15, 23, 42, .15);
    }
    .admin-searchable.open .admin-searchable-menu { display: block; }
    .admin-searchable-options { max-height: 240px; overflow-y: auto; }
    .admin-searchable-option {
        display: flex;
        align-items: center;
        gap: .5rem;
        white-space: normal;
        border-radius: 0;
    }
    .admin-searchable-option.active,
    .admin-searchable-option.is-selected {
        background: #e0e7ff;
        color: #3730a3;
    }
    .admin-searchable-option input { margin: 0; }
    .admin-searchable-empty { padding: .5rem .75rem; color: #6c757d; font-size: .875rem; }
    .admin-searchable.is-invalid .admin-searchable-control { border-color: #dc3545; }
    .admin-searchable.is-invalid ~ .invalid-feedback { display: block; }
</style>

<script>
    (function () {
        var INIT_FLAG = 'data-searchable-initialized';

        function label(option) {
            return (option.textContent || '').trim() || option.value;
        }

        function excluded(option) {
            return option.hidden || option.disabled;
        }

        function selectedOptions(state) {
            return Array.prototype.filter.call(state.select.selectedOptions, function (option) {
                return option.value !== '' && !excluded(option);
            });
        }

        function setActive(state, index) {
            state.visible.forEach(function (row, rowIndex) {
                row.classList.toggle('active', rowIndex === index);
            });
            state.activeIndex = index;
            var active = state.visible[index];
            if (active && active.scrollIntoView) {
                active.scrollIntoView({ block: 'nearest' });
            }
        }

        function sync(state) {
            var selected = selectedOptions(state);
            var value = selected.map(label).join(', ');

            state.control.disabled = state.select.disabled;
            state.control.classList.toggle('is-invalid', state.select.classList.contains('is-invalid'));
            state.wrapper.classList.toggle('is-invalid', state.select.classList.contains('is-invalid'));
            state.control.setAttribute('aria-required', state.select.required ? 'true' : 'false');
            state.control.setAttribute('aria-disabled', state.select.disabled ? 'true' : 'false');
            state.value.textContent = value || state.placeholder;
            state.control.classList.toggle('is-placeholder', value === '');
            renderOptions(state);
        }

        function renderOptions(state) {
            var query = state.search.value.trim().toLowerCase();
            var options = Array.prototype.filter.call(state.select.options, function (option) {
                return !excluded(option);
            });

            state.options.replaceChildren();
            state.visible = [];

            options.forEach(function (option) {
                var optionLabel = label(option);
                var haystack = (optionLabel + ' ' + option.value).toLowerCase();
                if (query && haystack.indexOf(query) === -1) {
                    return;
                }

                var selected = state.multiple
                    ? option.selected
                    : String(state.select.value) === String(option.value);
                var row = document.createElement(state.multiple ? 'label' : 'button');
                row.className = 'dropdown-item admin-searchable-option';
                row.classList.toggle('is-selected', selected);
                row.setAttribute('role', 'option');
                row.setAttribute('aria-selected', selected ? 'true' : 'false');

                var text = document.createElement('span');
                text.textContent = optionLabel;

                if (state.multiple) {
                    var checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.checked = selected;
                    row.appendChild(checkbox);
                } else {
                    row.type = 'button';
                }

                row.appendChild(text);
                row.addEventListener('click', function (event) {
                    if (state.multiple) {
                        event.preventDefault();
                        option.selected = !option.selected;
                        state.select.dispatchEvent(new Event('change', { bubbles: true }));
                        sync(state);
                        return;
                    }

                    state.select.value = option.value;
                    state.select.dispatchEvent(new Event('change', { bubbles: true }));
                    close(state);
                    sync(state);
                    state.control.focus();
                });
                row.addEventListener('mouseenter', function () {
                    setActive(state, state.visible.indexOf(row));
                });

                state.options.appendChild(row);
                state.visible.push(row);
            });

            if (state.visible.length === 0) {
                var empty = document.createElement('div');
                empty.className = 'admin-searchable-empty';
                empty.textContent = 'No matches found';
                state.options.appendChild(empty);
            }

            state.activeIndex = 0;
            setActive(state, 0);
        }

        function open(state) {
            if (state.select.disabled || state.open) {
                return;
            }

            state.open = true;
            state.wrapper.classList.add('open');
            state.menu.classList.add('show');
            state.control.setAttribute('aria-expanded', 'true');

            state.search.value = '';
            renderOptions(state);
            state.search.focus();
        }

        function close(state) {
            state.open = false;
            state.wrapper.classList.remove('open');
            state.menu.classList.remove('show');
            state.control.setAttribute('aria-expanded', 'false');
        }

        function bind(state) {
            state.control.addEventListener('click', function () {
                if (state.open) {
                    close(state);
                } else {
                    open(state);
                }
            });

            state.search.addEventListener('input', function () {
                state.activeIndex = 0;
                renderOptions(state);
            });

            state.search.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    close(state);
                    state.control.focus();
                } else if (event.key === 'ArrowDown') {
                    event.preventDefault();
                    if (state.visible.length) {
                        setActive(state, Math.min(state.activeIndex + 1, state.visible.length - 1));
                    }
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (state.visible.length) {
                        setActive(state, Math.max(state.activeIndex - 1, 0));
                    }
                } else if (event.key === 'Enter') {
                    event.preventDefault();
                    var active = state.visible[state.activeIndex];
                    if (active) {
                        active.click();
                    }
                }
            });

            state.select.addEventListener('change', function () {
                sync(state);
            });
            state.select.addEventListener('input', function () {
                sync(state);
            });
            state.select.addEventListener('focus', function () {
                state.control.focus();
            });

            if (state.select.form) {
                state.select.form.addEventListener('reset', function () {
                    window.setTimeout(function () {
                        sync(state);
                    }, 0);
                });
            }

            var attributeObserver = new MutationObserver(function () {
                sync(state);
            });
            attributeObserver.observe(state.select, {
                attributes: true,
                attributeFilter: ['class', 'disabled', 'required']
            });
        }

        function create(select) {
            if (select.getAttribute(INIT_FLAG) === 'true') {
                return;
            }

            var placeholderOption = Array.prototype.find.call(stateOptions(select), function (option) {
                return option.value === '';
            });
            var placeholder = select.getAttribute('data-placeholder')
                || (placeholderOption ? label(placeholderOption) : '')
                || 'Select...';

            var wrapper = document.createElement('div');
            wrapper.className = 'admin-searchable';

            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(select);
            select.classList.add('admin-searchable-native');
            select.setAttribute(INIT_FLAG, 'true');
            select.setAttribute('aria-hidden', 'true');
            select.setAttribute('tabindex', '-1');

            var control = document.createElement('button');
            control.type = 'button';
            control.className = 'form-select admin-searchable-control';
            control.setAttribute('aria-haspopup', 'listbox');
            control.setAttribute('aria-expanded', 'false');

            var value = document.createElement('span');
            value.className = 'admin-searchable-value';
            var caret = document.createElement('span');
            caret.className = 'admin-searchable-caret';
            caret.innerHTML = '<i class="bi bi-chevron-down"></i>';
            control.appendChild(value);
            control.appendChild(caret);

            var menu = document.createElement('div');
            menu.className = 'dropdown-menu w-100 admin-searchable-menu';

            var searchWrap = document.createElement('div');
            searchWrap.className = 'p-2 border-bottom';
            var search = document.createElement('input');
            search.type = 'search';
            search.className = 'form-control form-control-sm admin-searchable-input';
            search.placeholder = select.getAttribute('data-search-placeholder') || 'Search...';
            search.setAttribute('aria-label', 'Search options');
            searchWrap.appendChild(search);

            var options = document.createElement('div');
            options.className = 'admin-searchable-options';
            options.setAttribute('role', 'listbox');

            menu.appendChild(searchWrap);
            menu.appendChild(options);
            wrapper.appendChild(control);
            wrapper.appendChild(menu);

            var state = {
                select: select,
                wrapper: wrapper,
                control: control,
                menu: menu,
                search: search,
                options: options,
                value: value,
                placeholder: placeholder,
                multiple: select.multiple,
                open: false,
                activeIndex: 0,
                visible: []
            };
            wrapper.adminSearchable = state;

            bind(state);
            sync(state);
        }

        function stateOptions(select) {
            return Array.prototype.slice.call(select.options);
        }

        function init(root) {
            var scope = root || document;
            var selects = scope.querySelectorAll('select[data-searchable]:not([' + INIT_FLAG + '])');
            Array.prototype.forEach.call(selects, create);
        }

        document.addEventListener('DOMContentLoaded', function () {
            init(document);
        });

        document.addEventListener('mousedown', function (event) {
            Array.prototype.forEach.call(document.querySelectorAll('.admin-searchable.open'), function (wrapper) {
                if (!wrapper.contains(event.target)) {
                    close(wrapper.adminSearchable);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                Array.prototype.forEach.call(document.querySelectorAll('.admin-searchable.open'), function (wrapper) {
                    close(wrapper.adminSearchable);
                });
            }
        });

        var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                Array.prototype.forEach.call(mutation.addedNodes, function (node) {
                    if (node.nodeType !== 1) {
                        return;
                    }
                    if (node.matches && node.matches('select[data-searchable]:not([' + INIT_FLAG + '])')) {
                        create(node);
                    }
                    init(node);
                });
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });

        window.AdminSearchableSelect = {
            init: init,
            refresh: function (select) {
                var wrapper = select && select.closest('.admin-searchable');
                if (wrapper && wrapper.adminSearchable) {
                    sync(wrapper.adminSearchable);
                }
            }
        };
    })();
</script>
