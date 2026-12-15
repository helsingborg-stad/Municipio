import Autosave from "./editor/autosave";
import DragAndDrop from "./editor/dragAndDrop";
import Module from "./editor/module";
import Thickbox from "./editor/thickbox";
import Validate from "./editor/validate";

import Helpers from "./helpers/helpers";
import Widget from "./helpers/widget";
import Modal from "./prompt/modal";

if (!parent.Modularity) {
	var Modularity = parent.Modularity || {};
	Modularity.Editor = Modularity.Editor || {};
	Modularity.Editor.Autosave = new Autosave(Modularity);
	Modularity.Editor.DragAndDrop = new DragAndDrop(Modularity);
	Modularity.Editor.Module = new Module(Modularity);
	Modularity.Editor.Thickbox = new Thickbox(Modularity);
	Modularity.Editor.Validate = new Validate(Modularity);

	Modularity.Helpers = Modularity.Helpers || {};
	Modularity.Helpers.Helpers = new Helpers(Modularity);
	Modularity.Helpers.Widget = new Widget(Modularity);

	Modularity.Prompt = Modularity.Prompt || {};

	Modularity.Prompt.Modal = new Modal((id) => {
		const { Thickbox, Module } = Modularity.Editor;
		if (Thickbox.postAction === "edit-inline-not-saved") {
			Modularity.Prompt.Modal.close();
			window.location.reload();
		} else if (Module.isEditingModule()) {
			Thickbox.modulePostCreated(id);
		} else {
			Modularity.Prompt.Modal.close();
		}
	});

	parent.Modularity = Modularity;

	(($) => {
		$('input[type="checkbox"].sidebar-area-activator').on(
			"click",
			function (e) {
				var isChecked = $(this).is(":checked");
				var value = $(this).attr("value");

				if (e.shiftKey) {
					if (!isChecked) {
						$(
							'input.sidebar-area-activator[type="checkbox"][value="' +
								value +
								'"]',
						).attr("checked", false);
					} else {
						$(
							'input.sidebar-area-activator[type="checkbox"][value="' +
								value +
								'"]',
						).attr("checked", true);
					}
				}
			},
		);
	})(jQuery);

	(($) => {
		// Show spinner when clicking save on Modularity options page
		$("#modularity-options #publish").on("click", function () {
			$(this).siblings(".spinner").css("visibility", "visible");
		});

		// Remove the first menu item in the Modularity submenu (admin menu)
		$('a.wp-first-item[href="admin.php?page=modularity"]')
			.parent("li")
			.remove();

		// Trigger autosave when switching tabs
		$("#modularity-tabs a").on("click", (e) => {
			if (wp.autosave) {
				$(window).unbind();

				wp.autosave.server.triggerSave();

				$(document).ajaxComplete(() => true);
			}

			return true;
		});
	})(jQuery);

	/* Auto scrolling content */
	jQuery(document).ready(($) => {
		if ($("#modularity-mb-modules").length) {
			var offset = $("#modularity-mb-modules").offset();
			$(document).scroll(() => {
				if (
					$(window).scrollTop() + 50 > offset.top &&
					!$("#modularity-mb-modules").hasClass("is-fixed")
				) {
					$("#modularity-mb-modules").addClass("is-fixed");
				} else if (
					$(window).scrollTop() + 50 < offset.top &&
					$("#modularity-mb-modules").hasClass("is-fixed")
				) {
					$("#modularity-mb-modules").removeClass("is-fixed");
				}
			});
		}

		$(".modularity-edit-module a").on("click", (e) => {
			e.preventDefault();

			Modularity.Editor.Thickbox.postAction = "edit-inline-not-saved";
			Modularity.Prompt.Modal.open(e.currentTarget.href, e.currentTarget.dataset.moduleName, undefined, e.currentTarget.parentElement.parentElement);
		});
	});
}
