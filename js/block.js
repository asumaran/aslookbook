/* Block editor: a Products button on each photo of a gallery. */
(function () {
  'use strict';

  var h = wp.element.createElement;
  var useEffect = wp.element.useEffect;
  var useRef = wp.element.useRef;
  var useState = wp.element.useState;

  function ProductsModal(props) {
    var root = useRef();
    useEffect(function () {
      var flush = null;
      var closed = false;
      root.current.textContent = 'Loading…';
      GLRY_products.load(props.id).then(function (photo) {
        if (!closed) flush = GLRY_products.edit(root.current, photo);
      }, function () {
        if (!closed) root.current.textContent = 'The products could not be loaded.';
      });
      return function () {
        closed = true;
        if (flush) flush();
      };
    }, [props.id]);
    return h(wp.components.Modal, { title: 'Gallery products', className: 'glry_products_modal', onRequestClose: props.onClose },
      h('div', { ref: root, className: 'glry_products' }));
  }

  function ProductsControls(props) {
    var state = useState(false);
    var open = function () { state[1](true); };
    return h(wp.element.Fragment, null,
      h(wp.blockEditor.BlockControls, { group: 'other' },
        h(wp.components.ToolbarButton, { onClick: open }, 'Products')),
      h(wp.blockEditor.InspectorControls, null,
        h(wp.components.PanelBody, { title: 'Gallery products' },
          h('p', null, 'Pin products on this photo. Visitors see them when the gallery opens.'),
          h(wp.components.Button, { variant: 'secondary', onClick: open }, 'Edit products'))),
      state[0] && h(ProductsModal, { id: props.id, onClose: function () { state[1](false); } }));
  }

  wp.hooks.addFilter('editor.BlockEdit', 'aslookbook/products', wp.compose.createHigherOrderComponent(function (BlockEdit) {
    return function (props) {
      var show = props.name === 'core/image' && props.isSelected && props.attributes.id;
      return h(wp.element.Fragment, null, h(BlockEdit, props), show ? h(ProductsControls, { id: props.attributes.id }) : null);
    };
  }, 'withGalleryProducts'));
})();
