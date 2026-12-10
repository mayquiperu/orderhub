/**
 * OrderHub - interacción del panel (by mayquiperu)
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		// Seleccionar / deseleccionar todo.
		var checkAll = document.getElementById('oh-check-all');
		if (checkAll) {
			checkAll.addEventListener('change', function () {
				document.querySelectorAll('.oh-row-check').forEach(function (box) {
					box.checked = checkAll.checked;
				});
			});
		}

		// Confirmación de acciones masivas (pide al menos una selección).
		// La confirmación visual ya la hace el botón con [data-confirm].
		var bulkForm = document.getElementById('oh-bulk-form');
		if (bulkForm) {
			bulkForm.addEventListener('submit', function (event) {
				var checked = document.querySelectorAll('.oh-row-check:checked');
				if (!checked.length) {
					event.preventDefault();
					alert('Selecciona al menos un pedido.');
				}
			});
		}

		// Selector de etapa por fila: al cambiarlo, se envía al instante.
		document.querySelectorAll('.oh-stage-inline').forEach(function (select) {
			select.addEventListener('change', function () {
				var url = select.getAttribute('data-url') || 'admin-post.php';
				var form = document.createElement('form');
				form.method = 'post';
				form.action = url;

				function add(name, value) {
					var input = document.createElement('input');
					input.type = 'hidden';
					input.name = name;
					input.value = value;
					form.appendChild(input);
				}

				add('action', 'orderhub_stage');
				add('order_id', select.getAttribute('data-order-id'));
				add('stage', select.value);
				add('back', select.getAttribute('data-back') || '');
				add('orderhub_nonce', select.getAttribute('data-nonce'));

				document.body.appendChild(form);
				form.submit();
			});
		});

		// Confirmaciones genéricas (eliminar usuario, etc.).
		document.querySelectorAll('form [data-confirm]').forEach(function (el) {
			if (el.tagName === 'BUTTON' || el.tagName === 'SUBMIT') {
				el.addEventListener('click', function (event) {
					if (!window.confirm(el.getAttribute('data-confirm'))) {
						event.preventDefault();
					}
				});
			}
		});
	});
})();
