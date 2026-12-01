/**
 * Gutenberg Blocks Registration Script
 *
 * Blocks registered:
 * - amannex/project-grid
 * - amannex/featured-projects
 * - amannex/project-filter
 */

(function (wp) {
  const { registerBlockType } = wp.blocks;
  const { createElement: el, Fragment } = wp.element;
  const { InspectorControls } = wp.blockEditor || wp.editor;
  const { PanelBody, RangeControl, SelectControl, ToggleControl } = wp.components;
  const ServerSideRender = wp.serverSideRender || wp.components.ServerSideRender;
  const { __ } = wp.i18n;

  // Retrieve localized categories
  const categoryOptions = [
    { label: __('All Categories', 'my-projects'), value: '' }
  ];

  if (window.amannexBlockData && window.amannexBlockData.categories) {
    window.amannexBlockData.categories.forEach(function (cat) {
      categoryOptions.push({ label: cat.label, value: cat.value });
    });
  }

  const statusOptions = [
    { label: __('All Statuses', 'my-projects'), value: '' },
    { label: __('Completed', 'my-projects'), value: 'completed' },
    { label: __('In Progress', 'my-projects'), value: 'in_progress' },
    { label: __('Concept / Prototype', 'my-projects'), value: 'concept' },
    { label: __('Archived', 'my-projects'), value: 'archived' }
  ];

  const orderbyOptions = [
    { label: __('Published Date', 'my-projects'), value: 'date' },
    { label: __('Project Title', 'my-projects'), value: 'title' },
    { label: __('Random', 'my-projects'), value: 'rand' },
    { label: __('Menu Order', 'my-projects'), value: 'menu_order' }
  ];

  const orderOptions = [
    { label: __('Descending (Newest first / Z-A)', 'my-projects'), value: 'DESC' },
    { label: __('Ascending (Oldest first / A-Z)', 'my-projects'), value: 'ASC' }
  ];

  /* ---------------------------------------------------------------
     1. Block: amannex/project-grid
  --------------------------------------------------------------- */
  registerBlockType('amannex/project-grid', {
    title: __('Project Grid', 'my-projects'),
    description: __('Display a responsive grid of portfolio projects with live filters.', 'my-projects'),
    icon: 'grid-view',
    category: 'amannex',

    edit: function (props) {
      const { attributes, setAttributes } = props;

      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Grid Layout & Display', 'my-projects'), initialOpen: true },
            el(SelectControl, {
              label: __('Layout Preset', 'my-projects'),
              value: attributes.layout || 'grid',
              options: [
                { label: __('Card Grid', 'my-projects'), value: 'grid' },
                { label: __('Horizontal Case-Study List', 'my-projects'), value: 'list' },
                { label: __('Minimal Developer Rows', 'my-projects'), value: 'minimal' }
              ],
              onChange: function (val) { setAttributes({ layout: val }); }
            }),
            el(RangeControl, {
              label: __('Columns (Grid layout only)', 'my-projects'),
              value: attributes.columns,
              onChange: function (val) { setAttributes({ columns: val }); },
              min: 1,
              max: 4
            }),
            el(RangeControl, {
              label: __('Number of Projects', 'my-projects'),
              value: attributes.count,
              onChange: function (val) { setAttributes({ count: val }); },
              min: 1,
              max: 30
            }),
            el(ToggleControl, {
              label: __('Show Category Filter Tabs', 'my-projects'),
              checked: attributes.showFilter,
              onChange: function (val) { setAttributes({ showFilter: val }); }
            }),
            el(ToggleControl, {
              label: __('Enable Pagination', 'my-projects'),
              checked: attributes.pagination,
              onChange: function (val) { setAttributes({ pagination: val }); }
            }),
            el(ToggleControl, {
              label: __('Use Server-Side AJAX Filtering', 'my-projects'),
              checked: attributes.ajax,
              onChange: function (val) { setAttributes({ ajax: val }); }
            })
          ),
          el(
            PanelBody,
            { title: __('Query & Filters', 'my-projects'), initialOpen: false },
            el(SelectControl, {
              label: __('Filter by Category', 'my-projects'),
              value: attributes.category,
              options: categoryOptions,
              onChange: function (val) { setAttributes({ category: val }); }
            }),
            el(SelectControl, {
              label: __('Filter by Status', 'my-projects'),
              value: attributes.status,
              options: statusOptions,
              onChange: function (val) { setAttributes({ status: val }); }
            }),
            el(SelectControl, {
              label: __('Order By', 'my-projects'),
              value: attributes.orderby,
              options: orderbyOptions,
              onChange: function (val) { setAttributes({ orderby: val }); }
            }),
            el(SelectControl, {
              label: __('Sort Order', 'my-projects'),
              value: attributes.order,
              options: orderOptions,
              onChange: function (val) { setAttributes({ order: val }); }
            })
          )
        ),
        el(
          'div',
          { className: 'amx-editor-block-preview' },
          el(ServerSideRender, {
            block: 'amannex/project-grid',
            attributes: attributes
          })
        )
      );
    },

    save: function () {
      return null; // Dynamic block, rendered on server
    }
  });

  /* ---------------------------------------------------------------
     2. Block: amannex/featured-projects
  --------------------------------------------------------------- */
  registerBlockType('amannex/featured-projects', {
    title: __('Featured Projects', 'my-projects'),
    description: __('Showcase your starred and high-priority portfolio projects.', 'my-projects'),
    icon: 'star-filled',
    category: 'amannex',

    edit: function (props) {
      const { attributes, setAttributes } = props;

      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Featured Grid Settings', 'my-projects'), initialOpen: true },
            el(RangeControl, {
              label: __('Columns', 'my-projects'),
              value: attributes.columns,
              onChange: function (val) { setAttributes({ columns: val }); },
              min: 1,
              max: 4
            }),
            el(RangeControl, {
              label: __('Number of Projects', 'my-projects'),
              value: attributes.count,
              onChange: function (val) { setAttributes({ count: val }); },
              min: 1,
              max: 12
            })
          )
        ),
        el(
          'div',
          { className: 'amx-editor-block-preview' },
          el(ServerSideRender, {
            block: 'amannex/featured-projects',
            attributes: attributes
          })
        )
      );
    },

    save: function () {
      return null;
    }
  });

  /* ---------------------------------------------------------------
     3. Block: amannex/project-filter
  --------------------------------------------------------------- */
  registerBlockType('amannex/project-filter', {
    title: __('Project Categories / Filter', 'my-projects'),
    description: __('Display project category filter buttons or visual overview cards.', 'my-projects'),
    icon: 'filter',
    category: 'amannex',

    edit: function (props) {
      const { attributes, setAttributes } = props;

      return el(
        Fragment,
        null,
        el(
          InspectorControls,
          null,
          el(
            PanelBody,
            { title: __('Filter Settings', 'my-projects'), initialOpen: true },
            el(SelectControl, {
              label: __('Display Style', 'my-projects'),
              value: attributes.style,
              options: [
                { label: __('Pills / Buttons', 'my-projects'), value: 'pills' },
                { label: __('Cards Grid', 'my-projects'), value: 'cards' }
              ],
              onChange: function (val) { setAttributes({ style: val }); }
            }),
            el(ToggleControl, {
              label: __('Hide Empty Categories', 'my-projects'),
              checked: attributes.hideEmpty,
              onChange: function (val) { setAttributes({ hideEmpty: val }); }
            })
          )
        ),
        el(
          'div',
          { className: 'amx-editor-block-preview' },
          el(ServerSideRender, {
            block: 'amannex/project-filter',
            attributes: attributes
          })
        )
      );
    },

    save: function () {
      return null;
    }
  });
})(window.wp);
