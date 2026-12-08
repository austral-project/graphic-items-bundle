/*
 * This file is part of the Austral GraphicItems Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

import { Config, DomEventManager, Request } from "@austral/design";
import abstractComponent from "@austral/design/core/abstract/abstractComponent";

/**
 * Selector of a picto (Austral:GraphicItemPicker, field GraphicItemField).
 *
 *   <div data-graphic-item-picker='{"input": "#form_picto", "url": "/austral-admin/graphic-items-picker", "modal": "graphic-item-picker"}'>
 *     <span data-graphic-item-preview></span>
 *     <button type="button" data-graphic-item-open>…</button>
 *     <button type="button" data-graphic-item-clear>…</button>
 *   </div>
 *
 * The modal of the pictos is shared by every selector of the page: at the first opening, it is loaded from "url"
 * (page module graphic-items-picker of the admin, JSON {status: "success", templateHtml}), added to the body and
 * initialised as the other components (components::load), then opened with the events of the Modal of design-bundle
 * (modal::<id>::open / close). A choice writes its keyname (<library>/<name>) in the input of the selector that opened
 * the modal (event "change"), shows it and closes the modal; the button "delete" empties the input. The groups are
 * filtered by [data-graphic-item-category], the pictos by the words of [data-graphic-item-search].
 */
export default class GraphicItemPicker extends abstractComponent {

  /**
   * The selector that opened the shared modal.
   *
   * @type {GraphicItemPicker|null}
   */
  static current = null;

  /**
   * Loading of the shared modal, by id.
   *
   * @type {Object<string, Promise<HTMLElement|null>>}
   */
  static loadings = {};

  static initComponent() {
    super.initComponent("graphic-item-picker");
  }

  create() {
    let options = {};
    try {
      options = JSON.parse(this.element.getAttribute("data-graphic-item-picker")) || {};
    } catch (e) {
      options = {};
    }
    this.options = Object.assign({input: null, url: null, modal: "graphic-item-picker"}, options);
    this.input = this.options.input ? document.querySelector(this.options.input) : null;
    this.preview = this.element.querySelector("[data-graphic-item-preview]");
    this.openButton = this.element.querySelector("[data-graphic-item-open]");
    this.clearButton = this.element.querySelector("[data-graphic-item-clear]");
    this.updateClearButton();
  }

  addEventListener() {
    super.addEventListener();
    if (!this.input) {
      return;
    }
    if (this.openButton && this.options.url) {
      DomEventManager.addListener("click", (event) => {
        event.preventDefault();
        this.open();
      }, this.openButton);
    }
    if (this.clearButton) {
      DomEventManager.addListener("click", (event) => {
        event.preventDefault();
        this.clear();
      }, this.clearButton);
    }
  }

  /**
   * Opens the shared modal for this selector, loaded at the first opening.
   *
   * @return {Promise<void>}
   */
  async open() {
    if (this.openButton) {
      this.openButton.classList.add("load");
    }
    let modal = null;
    try {
      modal = await GraphicItemPicker.loadModal(this.options.url, this.options.modal);
    } finally {
      if (this.openButton) {
        this.openButton.classList.remove("load");
      }
    }
    if (!modal) {
      return;
    }
    GraphicItemPicker.current = this;
    GraphicItemPicker.markValue(modal, this.input.value);
    DomEventManager.dispatch("modal::" + this.options.modal + "::open");
  }

  /**
   * Writes the keyname of a choice in the input and shows its picto.
   *
   * @param {HTMLElement} choice [data-graphic-item-value]
   * @return {void}
   */
  choose(choice) {
    this.setValue(choice.getAttribute("data-graphic-item-value"));
    const picto = choice.querySelector("img");
    if (this.preview) {
      this.preview.replaceChildren();
    }
    if (this.preview && picto) {
      const image = picto.cloneNode(true);
      image.removeAttribute("loading");
      image.classList.add("graphic-item");
      this.preview.appendChild(image);
    }
    DomEventManager.dispatch("modal::" + this.options.modal + "::close");
  }

  /**
   * Empties the input and the picto shown.
   *
   * @return {void}
   */
  clear() {
    this.setValue("");
    if (this.preview) {
      this.preview.replaceChildren();
    }
  }

  /**
   * @param {string} value
   * @return {void}
   */
  setValue(value) {
    this.input.value = value;
    this.updateClearButton();
    this.input.dispatchEvent(new Event("change", {bubbles: true}));
  }

  /**
   * The button "delete" is hidden without picto.
   *
   * @return {void}
   */
  updateClearButton() {
    if (this.clearButton) {
      this.clearButton.hidden = !this.input || this.input.value === "";
    }
  }

  refreshComponent() {
    this.input = this.options.input ? document.querySelector(this.options.input) : null;
    this.updateClearButton();
  }

  /**
   * The shared modal: the one of the page, else loaded from the url once, added to the body and initialised.
   *
   * @param {string} url
   * @param {string} id  Id of the modal
   * @return {Promise<HTMLElement|null>} The modal, null when it cannot be loaded
   */
  static loadModal(url, id) {
    if (!GraphicItemPicker.loadings[id]) {
      GraphicItemPicker.loadings[id] = new Promise((resolve) => {
        let settled = false;
        const finish = (modal) => {
          if (!settled) {
            settled = true;
            resolve(modal);
          }
        };
        // Modal added by an earlier opening whose Modal component was not ready in time
        const existing = document.getElementById(id);
        if (existing) {
          GraphicItemPicker.whenReady(existing, finish);
          return;
        }
        const request = new Request(url, "GET");
        // The callback of Request is called only for a successful answer: a refused (403), failed (500) or lost
        // request resolves null when execute() ends
        request.execute((fetchResponse) => fetchResponse.json().then((json) => {
          if (json.status !== "success") {
            finish(null);
            return;
          }
          const container = document.createElement("div");
          container.innerHTML = json.templateHtml;
          const modal = container.querySelector("#" + CSS.escape(id));
          if (!modal) {
            finish(null);
            return;
          }
          document.body.appendChild(modal);
          GraphicItemPicker.listenModal(modal);
          DomEventManager.dispatch("components::load", {timeout: 0});
          GraphicItemPicker.whenReady(modal, finish);
        }).catch(() => finish(null)))
          .then(() => {
            // Still loading: the Modal component is being initialised (whenReady resolves later)
            if (!document.getElementById(id)) {
              finish(null);
            }
          })
          .catch(() => finish(null));
      }).then((modal) => {
        if (!modal) {
          // A new opening tries again
          delete GraphicItemPicker.loadings[id];
        }
        return modal;
      });
    }
    return GraphicItemPicker.loadings[id];
  }

  /**
   * Resolves when the Modal component of design-bundle is initialised on the modal (its creation is asynchronous).
   *
   * @param {HTMLElement} modal
   * @param {function(HTMLElement|null): void} resolve
   * @param {number} [tries=0]
   * @return {void}
   */
  static whenReady(modal, resolve, tries = 0) {
    const component = Config.getComponentByElement("modal", modal);
    if (component && component.timeline) {
      resolve(modal);
      return;
    }
    if (tries >= 100) {
      resolve(null);
      return;
    }
    setTimeout(() => GraphicItemPicker.whenReady(modal, resolve, tries + 1), 50);
  }

  /**
   * The choices and the filters of the shared modal.
   *
   * @param {HTMLElement} modal
   * @return {void}
   */
  static listenModal(modal) {
    DomEventManager.addListener("click", (event) => {
      const choice = event.target.closest("[data-graphic-item-value]");
      if (choice && modal.contains(choice) && GraphicItemPicker.current) {
        event.preventDefault();
        GraphicItemPicker.current.choose(choice);
      }
    }, modal);
    const category = modal.querySelector("[data-graphic-item-category]");
    const search = modal.querySelector("[data-graphic-item-search]");
    if (category) {
      DomEventManager.addListener("change", () => GraphicItemPicker.filter(modal), category);
    }
    if (search) {
      DomEventManager.addListener("input", () => GraphicItemPicker.filter(modal), search);
    }
  }

  /**
   * Marks the choice of the value of the selector that opens the modal.
   *
   * @param {HTMLElement} modal
   * @param {string} value
   * @return {void}
   */
  static markValue(modal, value) {
    modal.querySelectorAll("[data-graphic-item-value]").forEach((choice) => {
      choice.setAttribute("aria-pressed", choice.getAttribute("data-graphic-item-value") === value ? "true" : "false");
    });
  }

  /**
   * Shows the groups of the category chosen and the pictos that have every word of the search.
   *
   * @param {HTMLElement} modal
   * @return {void}
   */
  static filter(modal) {
    const category = modal.querySelector("[data-graphic-item-category]")?.value ?? "";
    const words = (modal.querySelector("[data-graphic-item-search]")?.value ?? "").toLowerCase().split(/\s+/).filter((word) => word !== "");
    modal.querySelectorAll("[data-graphic-item-group]").forEach((group) => {
      let visible = 0;
      if (category === "" || group.getAttribute("data-graphic-item-group") === category) {
        group.querySelectorAll("[data-graphic-item-search-value]").forEach((item) => {
          const match = words.every((word) => item.getAttribute("data-graphic-item-search-value").includes(word));
          item.hidden = !match;
          visible += match ? 1 : 0;
        });
      }
      group.hidden = visible === 0;
    });
  }

}
DomEventManager.addListener("component::initialize", () => {
  GraphicItemPicker.initComponent();
});
