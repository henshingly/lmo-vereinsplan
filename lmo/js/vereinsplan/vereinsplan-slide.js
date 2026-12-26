/**
 * Slide function for the Vereinsplan addon (replaces MooTools Fx.Slide)
 *
 * Opens and closes an element with a height animation.
 * show() and hide() work immediately, toggle() animates.
 *
 * Usage:
 *     var plan = new VpSlide('element-id');
 *     plan.hide();
 *     plan.show();
 *     plan.toggle();
 */
function VpSlide(id) {
    var self = this;

    this.element = document.getElementById(id);
    this.duration = '0.3s';
    this.isOpen = true;
    this.trigger = document.getElementById('toggle' + id);

    this.wrapper = document.createElement('div');
    this.wrapper.style.overflow = 'hidden';
    this.element.parentNode.insertBefore(this.wrapper, this.element);
    this.wrapper.appendChild(this.element);

    this.wrapper.addEventListener('transitionend', function (e) {
        if (e.target === self.wrapper && self.isOpen) {
            self.wrapper.style.height = 'auto';
        }
    });
}

/* Zustand am Auslöser vermerken (Barrierefreiheit, Pfeil im Stylesheet) */
VpSlide.prototype.mark = function () {
    if (this.trigger) {
        this.trigger.setAttribute('aria-expanded', this.isOpen ? 'true' : 'false');
    }
};

VpSlide.prototype.show = function () {
    this.wrapper.style.transition = 'none';
    this.wrapper.style.height = 'auto';
    this.isOpen = true;
    this.mark();
};

VpSlide.prototype.hide = function () {
    this.wrapper.style.transition = 'none';
    this.wrapper.style.height = '0px';
    this.isOpen = false;
    this.mark();
};

VpSlide.prototype.toggle = function () {
    if (this.isOpen) {
        this.wrapper.style.transition = 'none';
        this.wrapper.style.height = this.wrapper.offsetHeight + 'px';
        this.wrapper.offsetHeight;
        this.wrapper.style.transition = 'height ' + this.duration;
        this.wrapper.style.height = '0px';
        this.isOpen = false;
        this.mark();
    } else {
        this.wrapper.style.transition = 'height ' + this.duration;
        this.wrapper.style.height = this.element.offsetHeight + 'px';
        this.isOpen = true;
        this.mark();
    }
};
