import { api } from './api'
import type { CrudConfig, CrudField, Row, RowAction } from './components/CrudPage'
import { formatTaka } from './lib/money'

/** "faqs.view" -> row "faqs", column "view". */
export function permissionOption(name: string) {
  const [group = name, ...action] = name.split('.')

  return { value: name, label: action.join('.') || name, group }
}

const text = (value: unknown) => String(value ?? '')
const yesNo = (value: unknown) => (value ? 'Yes' : 'No')
const activeFilter = { name: 'active', label: 'Active', options: [{ value: '1', label: 'Active' }, { value: '0', label: 'Inactive' }] }
const activeColumn = { key: 'active', header: 'Active', render: (r: Row) => yesNo(r.active) }
const activeField: CrudField = { name: 'active', label: 'Active', type: 'checkbox', initial: true }
const onCreate: CrudField['when'] = (_, row) => row === null

/** A select filled from another module's list. */
function pick(name: string, label: string, endpoint: string, option: (item: Record<string, unknown>) => string, extra: Partial<CrudField> = {}): CrudField {
  return { name, label, type: 'select', required: true, optionsFrom: { endpoint, map: (item: Record<string, unknown>) => ({ value: item.id as number, label: option(item) }) }, ...extra }
}

const unitField = (name: string, label: string) => pick(name, label, '/v1/units', (u) => `${text(u.name)} (${text(u.symbol)})`)

/** A select of one client-editable list; the record stores the key. */
function catalogField(name: string, label: string, catalog: string): CrudField {
  return {
    name,
    label,
    type: 'select',
    required: true,
    optionsFrom: {
      endpoint: '/v1/catalog-entries',
      filter: (e: Record<string, unknown>) => e.catalog === catalog && e.active === true,
      map: (e: Record<string, unknown>) => ({ value: text(e.key), label: text(e.label) }),
    },
  }
}

const catalogs = [
  { value: 'item_type', label: 'Item type' },
  { value: 'storage_area_type', label: 'Storage area type' },
  { value: 'wastage_reason', label: 'Wastage reason' },
]

/**
 * Admin modules are data. Each entry becomes a route (`path`, gated by `${key}.view`) and a CrudPage.
 * Sidebar entries come from the API (/me/menus), so a module also needs its menu row seeded.
 */
/** The lines of one recipe: a plain CrudPage over the nested endpoint, shown at /recipes/:id/lines. */
export function recipeLinesConfig(recipeId: string): CrudConfig {
  return {
    key: 'recipe_lines',
    path: '/recipes',
    title: 'Recipe lines',
    noun: 'Line',
    endpoint: `/v1/recipes/${recipeId}/lines`,
    rowLabel: (r) => text(r.item),
    columns: [
      { key: 'item', header: 'Item', render: (r) => `${text(r.item)} (${text(r.item_code)})` },
      { key: 'quantity', header: 'Usable quantity', render: (r) => `${text(r.quantity)} ${text(r.unit)}` },
      { key: 'trim_loss_percent', header: 'Trim loss', render: (r) => `${text(r.trim_loss_percent)}%` },
    ],
    fields: [
      pick('item_id', 'Item', '/v1/items', (i) => `${text(i.name)} (${text(i.code)})`, { when: onCreate, optionsFrom: { endpoint: '/v1/items', filter: (i: Record<string, unknown>) => i.active === true, map: (i: Record<string, unknown>) => ({ value: i.id as number, label: `${text(i.name)} (${text(i.code)})` }) } }),
      { name: 'quantity', label: 'Usable quantity (in the item\'s recipe unit)', required: true, hint: 'What ends up in the dish, after trimming.' },
      { name: 'trim_loss_percent', label: 'Trim loss %', initial: '0', hint: 'Lost in preparation, e.g. peel or bone. Under 100.' },
    ],
  }
}

const statusLabel = (r: Row) => text(r.status).replace('_', ' ')
const statusOptions = (values: string[]) => values.map((v) => ({ value: v, label: v.replace('_', ' ') }))

/** Documents are read here and moved along their flow; they are created through the API (nested lines do not fit a plain form yet). */
function moveAction(base: string, key: string, label: string, to: string, from: string[], permission: string, confirm: string): RowAction {
  return {
    label,
    icon: 'check',
    permission,
    show: (r) => from.includes(String(r.status)),
    confirm: (r) => `${confirm} ${text(r.number)}?`,
    run: (r) => api.request('POST', `${base}/${r.id}/move`, { body: { status: to } }),
    done: `${key} ${to}`,
  }
}

const documentFlags = { canCreate: false, canDelete: false, rowCanEdit: () => false } as const

const qty = (r: Row, key = 'quantity') => `${text(r[key])} ${text(r.unit)}`
const readOnly = { canCreate: false, canDelete: false, rowCanEdit: () => false } as const
const dayField = (name: string, label: string, extra: Partial<CrudField> = {}): CrudField => ({ name, label, type: 'date', required: true, ...extra })

/** The store: stock, its movements, and alerts. Documents with lines and prep runs are created through the API; here they are read and moved along their flow. */
function storeModules(): CrudConfig[] {
  return [
    {
      key: 'stock_entries',
      path: '/stock',
      title: 'Stock on hand',
      noun: 'Stock',
      endpoint: '/v1/stock',
      search: true,
      ...readOnly,
      rowLabel: (r) => text(r.item),
      columns: [
        { key: 'item', header: 'Item', render: (r) => `${text(r.item)} (${text(r.item_code)})` },
        { key: 'outlet', header: 'Outlet' },
        { key: 'storage_area', header: 'Storage area' },
        { key: 'quantity', header: 'On hand', render: (r) => qty(r) },
        { key: 'value_paisa', header: 'Value', render: (r) => `৳${formatTaka(r.value_paisa)}` },
      ],
      fields: [],
    },
    {
      key: 'stock_entries',
      path: '/stock-entries',
      title: 'Stock ledger',
      noun: 'Entry',
      endpoint: '/v1/stock-entries',
      search: true,
      ...readOnly,
      filters: [{ name: 'type', label: 'Type', options: statusOptions(['receipt', 'issue', 'return', 'supplier_return', 'transfer', 'prep_input', 'prep_output', 'wastage', 'adjustment']) }],
      rowLabel: (r) => text(r.item),
      columns: [
        { key: 'occurred_on', header: 'Date', sortable: true },
        { key: 'type', header: 'Type', render: (r) => text(r.type).replace('_', ' ') },
        { key: 'item', header: 'Item' },
        { key: 'lot', header: 'Lot' },
        { key: 'storage_area', header: 'Storage area' },
        { key: 'quantity', header: 'Quantity', render: (r) => qty(r) },
      ],
      fields: [],
    },
    {
      key: 'lots',
      path: '/lots',
      title: 'Lots',
      noun: 'Lot',
      endpoint: '/v1/lots',
      search: true,
      ...readOnly,
      filters: [{ name: 'in_stock', label: 'Stock', options: [{ value: '1', label: 'In stock' }] }],
      rowLabel: (r) => text(r.code),
      columns: [
        { key: 'code', header: 'Lot', sortable: true },
        { key: 'item', header: 'Item' },
        { key: 'expiry_on', header: 'Expires', sortable: true },
        { key: 'on_hand', header: 'On hand', render: (r) => qty(r, 'on_hand') },
        { key: 'unit_cost', header: 'Cost per unit (paisa)' },
        { key: 'supplier', header: 'Supplier' },
      ],
      fields: [],
    },
    {
      key: 'transfers',
      path: '/transfers',
      title: 'Transfers',
      noun: 'Transfer',
      endpoint: '/v1/transfers',
      search: true,
      ...readOnly,
      filters: [{ name: 'status', label: 'Status', options: statusOptions(['draft', 'sent', 'received', 'cancelled']) }],
      rowLabel: (r) => text(r.number),
      rowActions: [
        moveAction('/v1/transfers', 'Transfer', 'Send', 'sent', ['draft'], 'transfers.update', 'Send'),
        moveAction('/v1/transfers', 'Transfer', 'Receive', 'received', ['sent'], 'transfers.receive', 'Receive'),
        moveAction('/v1/transfers', 'Transfer', 'Cancel', 'cancelled', ['draft'], 'transfers.update', 'Cancel'),
      ],
      columns: [
        { key: 'number', header: 'Number', sortable: true },
        { key: 'from', header: 'From', render: (r) => `${text(r.from_outlet)} / ${text(r.from)}` },
        { key: 'to', header: 'To', render: (r) => `${text(r.to_outlet)} / ${text(r.to)}` },
        { key: 'status', header: 'Status', sortable: true, render: statusLabel },
        { key: 'sent_on', header: 'Sent' },
        { key: 'received_on', header: 'Received' },
      ],
      fields: [],
    },
    {
      key: 'issue_requests',
      path: '/issue-requests',
      title: 'Issue requests',
      noun: 'Issue request',
      endpoint: '/v1/issue-requests',
      search: true,
      ...readOnly,
      filters: [{ name: 'status', label: 'Status', options: statusOptions(['draft', 'submitted', 'approved', 'rejected', 'issued', 'cancelled']) }],
      rowLabel: (r) => text(r.number),
      rowActions: [
        moveAction('/v1/issue-requests', 'Issue request', 'Submit', 'submitted', ['draft'], 'issue_requests.update', 'Submit'),
        moveAction('/v1/issue-requests', 'Issue request', 'Approve', 'approved', ['submitted'], 'issue_requests.approve', 'Approve'),
        moveAction('/v1/issue-requests', 'Issue request', 'Reject', 'rejected', ['submitted'], 'issue_requests.approve', 'Reject'),
        moveAction('/v1/issue-requests', 'Issue request', 'Issue', 'issued', ['approved'], 'issue_requests.issue', 'Issue the stock of'),
        moveAction('/v1/issue-requests', 'Issue request', 'Cancel', 'cancelled', ['draft', 'submitted', 'approved'], 'issue_requests.update', 'Cancel'),
      ],
      columns: [
        { key: 'number', header: 'Number', sortable: true },
        { key: 'outlet', header: 'Outlet' },
        { key: 'storage_area', header: 'Issued from' },
        { key: 'status', header: 'Status', sortable: true, render: statusLabel },
        { key: 'needed_on', header: 'Needed by', sortable: true },
        { key: 'created_by', header: 'Requested by' },
      ],
      fields: [],
    },
    {
      key: 'prep_runs',
      path: '/prep-runs',
      title: 'Prep production',
      noun: 'Prep run',
      endpoint: '/v1/prep-runs',
      search: true,
      ...readOnly,
      rowLabel: (r) => text(r.number),
      columns: [
        { key: 'number', header: 'Number', sortable: true },
        { key: 'recipe', header: 'Recipe' },
        { key: 'batches', header: 'Batches' },
        { key: 'output_quantity', header: 'Made' },
        { key: 'lot', header: 'Lot' },
        { key: 'prepared_on', header: 'Date', sortable: true },
      ],
      fields: [],
    },
    {
      key: 'wastage_entries',
      path: '/wastage',
      title: 'Wastage',
      noun: 'Wastage',
      endpoint: '/v1/wastage',
      canDelete: false,
      rowCanEdit: () => false,
      rowLabel: (r) => text(r.item),
      columns: [
        { key: 'wasted_on', header: 'Date', sortable: true },
        { key: 'item', header: 'Item' },
        { key: 'quantity', header: 'Quantity', render: (r) => qty(r) },
        { key: 'reason', header: 'Reason', render: (r) => text(r.reason).replace('_', ' ') },
        { key: 'storage_area', header: 'Storage area' },
        { key: 'value_paisa', header: 'Cost', sortable: true, render: (r) => `৳${formatTaka(r.value_paisa)}` },
      ],
      fields: [
        pick('storage_area_id', 'Storage area', '/v1/storage-areas', (a) => `${text(a.outlet)} / ${text(a.name)}`),
        pick('item_id', 'Item', '/v1/items', (i) => `${text(i.name)} (${text(i.code)})`),
        { name: 'quantity', label: "Quantity (in the item's stock unit)", required: true },
        catalogField('reason', 'Reason', 'wastage_reason'),
        dayField('wasted_on', 'Date'),
        { name: 'notes', label: 'Notes', type: 'textarea' },
      ],
    },
    {
      key: 'adjustments',
      path: '/adjustments',
      title: 'Adjustments',
      noun: 'Adjustment',
      endpoint: '/v1/adjustments',
      search: true,
      ...readOnly,
      filters: [{ name: 'status', label: 'Status', options: statusOptions(['submitted', 'approved', 'rejected']) }],
      rowLabel: (r) => text(r.number),
      rowActions: [
        moveAction('/v1/adjustments', 'Adjustment', 'Approve', 'approved', ['submitted'], 'adjustments.approve', 'Approve'),
        moveAction('/v1/adjustments', 'Adjustment', 'Reject', 'rejected', ['submitted'], 'adjustments.approve', 'Reject'),
      ],
      columns: [
        { key: 'number', header: 'Number', sortable: true },
        { key: 'item', header: 'Item' },
        { key: 'storage_area', header: 'Storage area' },
        { key: 'quantity', header: 'Change', render: (r) => qty(r) },
        { key: 'reason', header: 'Reason' },
        { key: 'status', header: 'Status', sortable: true, render: statusLabel },
      ],
      fields: [],
    },
    {
      key: 'supplier_returns',
      path: '/supplier-returns',
      title: 'Returns to suppliers',
      noun: 'Return',
      endpoint: '/v1/supplier-returns',
      search: true,
      ...readOnly,
      rowLabel: (r) => text(r.number),
      columns: [
        { key: 'number', header: 'Number', sortable: true },
        { key: 'supplier', header: 'Supplier' },
        { key: 'item', header: 'Item' },
        { key: 'lot', header: 'Lot' },
        { key: 'quantity', header: 'Quantity', render: (r) => qty(r) },
        { key: 'value_paisa', header: 'Value', render: (r) => `৳${formatTaka(r.value_paisa)}` },
        { key: 'returned_on', header: 'Date', sortable: true },
      ],
      fields: [],
    },
    {
      key: 'par_levels',
      path: '/par-levels',
      title: 'Par levels',
      noun: 'Par level',
      endpoint: '/v1/par-levels',
      rowLabel: (r) => text(r.item),
      columns: [
        { key: 'outlet', header: 'Outlet' },
        { key: 'item', header: 'Item' },
        { key: 'min_quantity', header: 'Reorder at', render: (r) => qty(r, 'min_quantity') },
        { key: 'par_quantity', header: 'Par level', render: (r) => qty(r, 'par_quantity') },
      ],
      fields: [
        pick('outlet_id', 'Outlet', '/v1/outlets', (o) => text(o.name), { when: onCreate }),
        pick('item_id', 'Item', '/v1/items', (i) => `${text(i.name)} (${text(i.code)})`, { when: onCreate }),
        { name: 'min_quantity', label: 'Reorder at (stock unit)', required: true, hint: 'At or under this quantity the item is listed for reordering.' },
        { name: 'par_quantity', label: 'Par level (stock unit)', required: true, hint: 'Orders bring stock back up to this.' },
      ],
    },
    {
      key: 'stock_alerts',
      path: '/expiring',
      title: 'Expiry alerts',
      noun: 'Lot',
      endpoint: '/v1/stock/expiring',
      ...readOnly,
      rowLabel: (r) => text(r.item),
      columns: [
        { key: 'expiry_on', header: 'Expires' },
        { key: 'days_left', header: 'Days left', render: (r) => (r.expired === true ? 'expired' : text(r.days_left)) },
        { key: 'item', header: 'Item' },
        { key: 'lot', header: 'Lot' },
        { key: 'storage_area', header: 'Storage area' },
        { key: 'quantity', header: 'On hand', render: (r) => qty(r) },
      ],
      fields: [],
    },
    {
      key: 'stock_alerts',
      path: '/reorder',
      title: 'Reorder suggestions',
      noun: 'Item',
      endpoint: '/v1/stock/reorder',
      ...readOnly,
      rowLabel: (r) => text(r.item),
      columns: [
        { key: 'outlet', header: 'Outlet' },
        { key: 'item', header: 'Item' },
        { key: 'on_hand', header: 'On hand', render: (r) => `${text(r.on_hand)} ${text(r.stock_unit)}` },
        { key: 'on_order', header: 'On order', render: (r) => `${text(r.on_order)} ${text(r.stock_unit)}` },
        { key: 'par_quantity', header: 'Par', render: (r) => `${text(r.par_quantity)} ${text(r.stock_unit)}` },
        { key: 'suggested_purchase_quantity', header: 'Order', render: (r) => `${text(r.suggested_purchase_quantity)} ${text(r.purchase_unit)}` },
      ],
      fields: [],
    },
  ]
}

export const modules: CrudConfig[] = [
  ...storeModules(),
  {
    key: 'requisitions',
    path: '/requisitions',
    title: 'Requisitions',
    noun: 'Requisition',
    endpoint: '/v1/requisitions',
    search: true,
    ...documentFlags,
    filters: [{ name: 'status', label: 'Status', options: statusOptions(['draft', 'submitted', 'approved', 'rejected', 'ordered', 'cancelled']) }],
    rowLabel: (r) => text(r.number),
    rowActions: [
      moveAction('/v1/requisitions', 'Requisition', 'Submit', 'submitted', ['draft'], 'requisitions.update', 'Submit'),
      moveAction('/v1/requisitions', 'Requisition', 'Approve', 'approved', ['submitted'], 'requisitions.approve', 'Approve'),
      moveAction('/v1/requisitions', 'Requisition', 'Reject', 'rejected', ['submitted'], 'requisitions.approve', 'Reject'),
      moveAction('/v1/requisitions', 'Requisition', 'Cancel', 'cancelled', ['draft', 'submitted', 'approved'], 'requisitions.update', 'Cancel'),
    ],
    columns: [
      { key: 'number', header: 'Number', sortable: true },
      { key: 'outlet', header: 'Outlet' },
      { key: 'status', header: 'Status', sortable: true, render: statusLabel },
      { key: 'needed_on', header: 'Needed by', sortable: true },
      { key: 'created_by', header: 'Requested by' },
    ],
    fields: [],
  },
  {
    key: 'purchase_orders',
    path: '/purchase-orders',
    title: 'Purchase orders',
    noun: 'Purchase order',
    endpoint: '/v1/purchase-orders',
    search: true,
    ...documentFlags,
    filters: [{ name: 'status', label: 'Status', options: statusOptions(['draft', 'submitted', 'approved', 'partly_received', 'received', 'closed', 'cancelled']) }],
    rowLabel: (r) => text(r.number),
    rowActions: [
      moveAction('/v1/purchase-orders', 'Purchase order', 'Submit', 'submitted', ['draft'], 'purchase_orders.update', 'Submit'),
      moveAction('/v1/purchase-orders', 'Purchase order', 'Approve', 'approved', ['submitted'], 'purchase_orders.approve', 'Approve'),
      moveAction('/v1/purchase-orders', 'Purchase order', 'Send back', 'draft', ['submitted'], 'purchase_orders.approve', 'Send back'),
      moveAction('/v1/purchase-orders', 'Purchase order', 'Close', 'closed', ['partly_received', 'received'], 'purchase_orders.update', 'Close'),
      moveAction('/v1/purchase-orders', 'Purchase order', 'Cancel', 'cancelled', ['draft', 'submitted', 'approved'], 'purchase_orders.update', 'Cancel'),
    ],
    columns: [
      { key: 'number', header: 'Number', sortable: true },
      { key: 'supplier', header: 'Supplier' },
      { key: 'outlet', header: 'Outlet' },
      { key: 'status', header: 'Status', sortable: true, render: statusLabel },
      { key: 'ordered_on', header: 'Ordered', sortable: true },
      { key: 'expected_on', header: 'Expected' },
    ],
    fields: [],
  },
  {
    key: 'deliveries',
    path: '/deliveries',
    title: 'Deliveries',
    noun: 'Delivery',
    endpoint: '/v1/deliveries',
    search: true,
    ...documentFlags,
    rowLabel: (r) => text(r.number),
    columns: [
      { key: 'number', header: 'Number', sortable: true },
      { key: 'purchase_order', header: 'Purchase order' },
      { key: 'supplier', header: 'Supplier' },
      { key: 'received_on', header: 'Received', sortable: true },
      { key: 'invoice_number', header: 'Invoice' },
    ],
    fields: [],
  },
  {
    key: 'invoices',
    path: '/invoices',
    title: 'Invoices',
    noun: 'Invoice',
    endpoint: '/v1/invoices',
    search: true,
    ...documentFlags,
    rowLabel: (r) => text(r.number),
    columns: [
      { key: 'number', header: 'Number', sortable: true },
      { key: 'supplier', header: 'Supplier' },
      { key: 'delivery', header: 'Delivery' },
      { key: 'invoice_date', header: 'Date', sortable: true },
      { key: 'total_paisa', header: 'Total', sortable: true, render: (r) => `৳${formatTaka(r.total_paisa)}` },
    ],
    fields: [],
  },
  {
    key: 'price_history',
    path: '/price-history',
    title: 'Price history',
    noun: 'Price',
    endpoint: '/v1/price-history',
    ...documentFlags,
    rowLabel: (r) => text(r.item),
    columns: [
      { key: 'recorded_on', header: 'Date', sortable: true },
      { key: 'item', header: 'Item' },
      { key: 'supplier', header: 'Supplier' },
      { key: 'price_paisa', header: 'Price (per purchase unit)', sortable: true, render: (r) => `৳${formatTaka(r.price_paisa)}` },
      { key: 'change_percent', header: 'Change', render: (r) => (r.change_percent === null ? '' : `${text(r.change_percent)}%`) },
    ],
    fields: [],
  },
  {
    key: 'recipes',
    path: '/recipes',
    title: 'Recipes',
    noun: 'Recipe',
    endpoint: '/v1/recipes',
    search: true,
    filters: [{ name: 'kind', label: 'Kind', options: [{ value: 'dish', label: 'Dish' }, { value: 'sub_recipe', label: 'Sub-recipe' }] }, activeFilter],
    rowLabel: (r) => text(r.name),
    rowLinks: [{ label: 'Lines', icon: 'list', permission: 'recipe_lines.view', to: (r) => `/recipes/${r.id}/lines` }],
    columns: [
      { key: 'name', header: 'Name', sortable: true },
      { key: 'kind', header: 'Kind', render: (r) => (r.is_sub_recipe ? `Makes ${text(r.output_item)}` : 'Dish') },
      { key: 'yield_quantity', header: 'Yield', render: (r) => `${text(r.yield_quantity)} ${text(r.yield_unit)}` },
      {
        key: 'cost',
        header: 'Cost',
        render: (r) => {
          if (!r.cost_complete) return `No price for ${(r.missing_items as string[]).join(', ')}`

          return r.is_sub_recipe ? `৳${formatTaka(r.cost_paisa)} for the yield` : `৳${formatTaka(r.cost_per_portion_paisa)} a portion`
        },
      },
      activeColumn,
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      pick('output_item_id', 'Makes this prepared item', '/v1/items', (i) => `${text(i.name)} (${text(i.code)})`, {
        required: false,
        hint: 'Leave blank for a dish. A sub-recipe makes a prepared item that other recipes can use.',
        optionsFrom: { endpoint: '/v1/items', filter: (i: Record<string, unknown>) => i.type === 'prepared', map: (i: Record<string, unknown>) => ({ value: i.id as number, label: `${text(i.name)} (${text(i.code)})` }) },
      }),
      { name: 'yield_quantity', label: 'Yield', required: true, hint: 'Portions for a dish; for a sub-recipe, how much it makes in the item\'s recipe unit.' },
      { name: 'notes', label: 'Method and notes', type: 'textarea' },
      activeField,
    ],
  },
  {
    key: 'menu_items',
    path: '/menu-items',
    title: 'Menu items',
    noun: 'Menu item',
    endpoint: '/v1/menu-items',
    search: true,
    filters: [activeFilter],
    rowLabel: (r) => text(r.name),
    columns: [
      { key: 'code', header: 'Code', sortable: true },
      { key: 'name', header: 'Name', sortable: true },
      { key: 'recipe', header: 'Recipe' },
      { key: 'selling_price_paisa', header: 'Price', sortable: true, render: (r) => `৳${formatTaka(r.selling_price_paisa)}` },
      { key: 'cost_per_portion_paisa', header: 'Cost', render: (r) => (r.cost_complete ? `৳${formatTaka(r.cost_per_portion_paisa)}` : 'Incomplete') },
      { key: 'food_cost_percent', header: 'Food cost', render: (r) => (r.food_cost_percent === null ? '' : `${text(r.food_cost_percent)}%`) },
      activeColumn,
    ],
    fields: [
      { name: 'code', label: 'Code', required: true },
      { name: 'name', label: 'Name', required: true },
      pick('recipe_id', 'Recipe', '/v1/recipes', (r) => text(r.name), {
        optionsFrom: { endpoint: '/v1/recipes', filter: (r: Record<string, unknown>) => r.is_sub_recipe === false, map: (r: Record<string, unknown>) => ({ value: r.id as number, label: text(r.name) }) },
      }),
      { name: 'selling_price_paisa', label: 'Selling price (৳)', type: 'money', required: true },
      activeField,
    ],
  },
  {
    key: 'items',
    path: '/items',
    title: 'Items',
    noun: 'Item',
    endpoint: '/v1/items',
    search: true,
    filters: [activeFilter],
    csv: { export: true, import: ['code', 'name', 'category', 'type', 'purchase_unit', 'stock_unit', 'recipe_unit', 'stock_per_purchase', 'recipe_per_stock'] },
    rowLabel: (r) => text(r.name),
    columns: [
      { key: 'code', header: 'Code', sortable: true },
      { key: 'name', header: 'Name', sortable: true },
      { key: 'category', header: 'Category' },
      { key: 'type_label', header: 'Type' },
      { key: 'units', header: 'Units', render: (r) => `1 ${text(r.purchase_unit)} = ${text(r.stock_per_purchase)} ${text(r.stock_unit)}; 1 ${text(r.stock_unit)} = ${text(r.recipe_per_stock)} ${text(r.recipe_unit)}` },
      activeColumn,
    ],
    fields: [
      { name: 'code', label: 'Code', required: true },
      { name: 'name', label: 'Name', required: true },
      pick('item_category_id', 'Category', '/v1/item-categories', (c) => text(c.name), { required: false }),
      catalogField('type', 'Type', 'item_type'),
      unitField('purchase_unit_id', 'Purchase unit'),
      unitField('stock_unit_id', 'Stock unit'),
      unitField('recipe_unit_id', 'Recipe unit'),
      { name: 'stock_per_purchase', label: 'Stock units in one purchase unit', hint: 'Leave blank to use the unit conversion.' },
      { name: 'recipe_per_stock', label: 'Recipe units in one stock unit', hint: 'Leave blank to use the unit conversion.' },
      activeField,
    ],
  },
  {
    key: 'item_categories',
    path: '/item-categories',
    title: 'Item categories',
    noun: 'Category',
    endpoint: '/v1/item-categories',
    search: true,
    csv: { export: true, import: ['name'] },
    rowLabel: (r) => text(r.name),
    columns: [{ key: 'name', header: 'Name', sortable: true }],
    fields: [{ name: 'name', label: 'Name', required: true }],
  },
  {
    key: 'units',
    path: '/units',
    title: 'Units',
    noun: 'Unit',
    endpoint: '/v1/units',
    search: true,
    rowLabel: (r) => text(r.name),
    columns: [
      { key: 'name', header: 'Name', sortable: true },
      { key: 'symbol', header: 'Symbol', sortable: true },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true, hint: 'Cannot be changed once an item uses the unit.' },
      { name: 'symbol', label: 'Symbol', required: true },
    ],
  },
  {
    key: 'unit_conversions',
    path: '/unit-conversions',
    title: 'Unit conversions',
    noun: 'Conversion',
    endpoint: '/v1/unit-conversions',
    rowLabel: (r) => `${text(r.from_unit)} to ${text(r.to_unit)}`,
    columns: [{ key: 'factor', header: 'Conversion', render: (r) => `1 ${text(r.from_unit)} = ${text(r.factor)} ${text(r.to_unit)}` }],
    fields: [
      unitField('from_unit_id', 'One'),
      unitField('to_unit_id', 'Is counted in'),
      { name: 'factor', label: 'How many', required: true, hint: 'Items keep the factor they were saved with.' },
    ],
  },
  {
    key: 'catalog_entries',
    path: '/catalog-entries',
    title: 'Types and reasons',
    noun: 'Entry',
    endpoint: '/v1/catalog-entries',
    canDelete: false,
    search: true,
    filters: [{ name: 'catalog', label: 'List', options: catalogs }],
    rowLabel: (r) => text(r.label),
    columns: [
      { key: 'catalog', header: 'List', render: (r) => catalogs.find((c) => c.value === r.catalog)?.label ?? text(r.catalog) },
      { key: 'label', header: 'Label', sortable: true },
      { key: 'key', header: 'Key' },
      activeColumn,
    ],
    fields: [
      { name: 'catalog', label: 'List', type: 'select', required: true, options: catalogs, when: onCreate },
      { name: 'key', label: 'Key', required: true, when: onCreate, hint: 'Lowercase letters, numbers and underscores. Fixed once saved.' },
      { name: 'label', label: 'Label', required: true },
      activeField,
    ],
  },
  {
    key: 'suppliers',
    path: '/suppliers',
    title: 'Suppliers',
    noun: 'Supplier',
    endpoint: '/v1/suppliers',
    search: true,
    filters: [activeFilter],
    csv: { export: true, import: ['name', 'contact_person', 'phone', 'email', 'address'] },
    rowLabel: (r) => text(r.name),
    columns: [
      { key: 'name', header: 'Name', sortable: true },
      { key: 'contact_person', header: 'Contact' },
      { key: 'phone', header: 'Phone' },
      activeColumn,
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'contact_person', label: 'Contact person' },
      { name: 'phone', label: 'Phone' },
      { name: 'email', label: 'Email' },
      { name: 'address', label: 'Address', type: 'textarea' },
      activeField,
    ],
  },
  {
    key: 'supplier_items',
    path: '/supplier-items',
    title: 'Supplier items',
    noun: 'Supplier item',
    endpoint: '/v1/supplier-items',
    search: true,
    csv: { export: true, import: ['supplier', 'item_code', 'supplier_code', 'last_price'] },
    rowLabel: (r) => `${text(r.item)} from ${text(r.supplier)}`,
    columns: [
      { key: 'supplier', header: 'Supplier' },
      { key: 'item', header: 'Item', render: (r) => `${text(r.item)} (${text(r.item_code)})` },
      { key: 'supplier_code', header: 'Supplier code' },
      { key: 'last_price_paisa', header: 'Last price', render: (r) => (typeof r.last_price_paisa === 'number' ? `৳${formatTaka(r.last_price_paisa)} / ${text(r.purchase_unit)}` : '') },
    ],
    fields: [
      pick('supplier_id', 'Supplier', '/v1/suppliers', (s) => text(s.name), { when: onCreate }),
      pick('item_id', 'Item', '/v1/items', (i) => `${text(i.name)} (${text(i.code)})`, { when: onCreate }),
      { name: 'supplier_code', label: "Supplier's code" },
      { name: 'last_price_paisa', label: 'Last price (৳ per purchase unit)', type: 'money' },
    ],
  },
  {
    key: 'outlets',
    path: '/outlets',
    title: 'Outlets',
    noun: 'Outlet',
    endpoint: '/v1/outlets',
    search: true,
    rowLabel: (r) => text(r.name),
    columns: [
      { key: 'code', header: 'Code', sortable: true },
      { key: 'name', header: 'Name', sortable: true },
      { key: 'is_central_kitchen', header: 'Central kitchen', render: (r) => yesNo(r.is_central_kitchen) },
      activeColumn,
    ],
    fields: [
      { name: 'code', label: 'Code', required: true },
      { name: 'name', label: 'Name', required: true },
      { name: 'is_central_kitchen', label: 'Central kitchen', type: 'checkbox' },
      { name: 'address', label: 'Address', type: 'textarea' },
      { name: 'phone', label: 'Phone' },
      activeField,
    ],
  },
  {
    key: 'storage_areas',
    path: '/storage-areas',
    title: 'Storage areas',
    noun: 'Storage area',
    endpoint: '/v1/storage-areas',
    search: true,
    rowLabel: (r) => text(r.name),
    columns: [
      { key: 'outlet', header: 'Outlet' },
      { key: 'name', header: 'Name', sortable: true },
      { key: 'type_label', header: 'Type' },
      activeColumn,
    ],
    fields: [
      pick('outlet_id', 'Outlet', '/v1/outlets', (o) => text(o.name), { when: onCreate }),
      { name: 'name', label: 'Name', required: true },
      catalogField('type', 'Type', 'storage_area_type'),
      activeField,
    ],
  },
  {
    key: 'users',
    path: '/users',
    title: 'Users',
    noun: 'User',
    endpoint: '/v1/users',
    search: true,
    filters: [{ name: 'status', label: 'Status', options: [{ value: 'active', label: 'Active' }, { value: 'suspended', label: 'Suspended' }] }],
    csv: { export: true, import: ['name', 'email', 'password'] },
    attachments: 'user',
    labels: (r) => ({ code: `USER:${r.id}`, title: String(r.name), lines: [String(r.email)] }),
    rowLabel: (r) => String(r.email),
    // The API refuses to edit or delete a superadmin; the buttons are simply not offered.
    rowCanEdit: (r) => !r.is_superadmin,
    rowCanDelete: (r) => !r.is_superadmin,
    rowActions: [
      {
        label: 'Suspend',
        icon: 'x',
        permission: 'users.update',
        show: (r) => !r.is_superadmin && r.status === 'active',
        confirm: (r) => `Suspend ${String(r.email)}? They are signed out everywhere and cannot sign in until reactivated.`,
        run: (r) => api.request('PATCH', `/v1/users/${r.id}/status`, { body: { status: 'suspended' } }),
        done: 'User suspended',
      },
      {
        label: 'Reactivate',
        icon: 'check',
        permission: 'users.update',
        show: (r) => r.status === 'suspended',
        run: (r) => api.request('PATCH', `/v1/users/${r.id}/status`, { body: { status: 'active' } }),
        done: 'User reactivated',
      },
      {
        label: 'Sign out everywhere',
        icon: 'log-out',
        permission: 'users.update',
        confirm: (r) => `Sign ${String(r.email)} out of every device?`,
        run: (r) => api.request('DELETE', `/v1/users/${r.id}/sessions`),
        done: 'Signed out everywhere',
      },
    ],
    columns: [
      { key: 'name', header: 'Name', sortable: true },
      { key: 'email', header: 'Email', sortable: true },
      { key: 'status', header: 'Status', render: (r) => (r.is_superadmin ? 'superadmin' : String(r.status)) },
      { key: 'roles', header: 'Roles', render: (r) => (Array.isArray(r.roles) ? r.roles.join(', ') : '') },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true },
      { name: 'email', label: 'Email', required: true },
      { name: 'password', label: 'Password', type: 'password', hint: 'At least 12 characters. When editing, leave blank to keep the current one.' },
      { name: 'roles', label: 'Roles', type: 'checkgroup', optionsFrom: { endpoint: '/v1/roles', map: (role: { name: string }) => ({ value: role.name, label: role.name }) } },
      { name: 'all_outlets', label: 'All outlets', type: 'checkbox', initial: true },
      { name: 'outlets', label: 'Outlets', type: 'checkgroup', when: (v) => !v.all_outlets, optionsFrom: { endpoint: '/v1/outlets', map: (o: { id: number; name: string }) => ({ value: String(o.id), label: o.name }) } },
    ],
  },
  {
    // The matrix: one row per module, one column per action, built from /v1/permissions ("faqs.view" -> row faqs, column view).
    key: 'roles',
    path: '/roles',
    title: 'Roles',
    noun: 'Role',
    endpoint: '/v1/roles',
    rowLabel: (r) => String(r.name),
    columns: [
      { key: 'name', header: 'Name' },
      { key: 'permissions', header: 'Permissions', render: (r) => (Array.isArray(r.permissions) ? r.permissions.length : 0) },
    ],
    fields: [
      { name: 'name', label: 'Name', required: true, hint: 'Lowercase letters, numbers, dashes and underscores.' },
      { name: 'permissions', label: 'Permissions', type: 'checkgroup', optionsFrom: { endpoint: '/v1/permissions', map: permissionOption } },
    ],
  },
  {
    // The tree, depth-first; drag reorders within the same parent. Entries come from the code: rename, reorder and hide only.
    key: 'menus',
    path: '/menus',
    title: 'Menus',
    noun: 'Menu entry',
    endpoint: '/v1/menus',
    canCreate: false,
    canDelete: false,
    reorder: { endpoint: '/v1/menus/reorder', group: (r) => r.parent_id ?? null },
    rowLabel: (r) => String(r.title),
    columns: [
      { key: 'title', header: 'Title', render: (r) => <span style={{ paddingLeft: `${Number(r.depth ?? 0) * 1.5}rem` }}>{String(r.title)}</span> },
      { key: 'path', header: 'Path' },
      { key: 'permission_name', header: 'Permission' },
      { key: 'active', header: 'Visible', render: (r) => (r.active ? 'Yes' : 'Hidden') },
    ],
    fields: [
      { name: 'title', label: 'Title', required: true },
      { name: 'icon', label: 'Icon', type: 'icon', hint: 'Shown beside the menu entry in the sidebar.' },
      { name: 'active', label: 'Visible in the sidebar', type: 'checkbox', initial: true, hint: 'Hiding an entry hides its children too; the pages stay protected by permissions.' },
    ],
  },
  {
    // Which notifications exist is decided by the code; wording and channels are edited here.
    key: 'notification_templates',
    path: '/notification-templates',
    title: 'Notification templates',
    noun: 'Template',
    endpoint: '/v1/notification-templates',
    canCreate: false,
    canDelete: false,
    rowLabel: (r) => String(r.key),
    columns: [
      { key: 'key', header: 'Key' },
      { key: 'subject', header: 'Subject' },
      { key: 'channels', header: 'Sent as', render: (r) => [r.in_app && 'in-app', r.email && 'email'].filter(Boolean).join(', ') || 'off' },
    ],
    fields: [
      { name: 'subject', label: 'Subject', required: true },
      { name: 'body', label: 'Message', type: 'textarea', required: true, hint: 'Words in braces, such as {name}, are filled in when it is sent.' },
      { name: 'in_app', label: 'Show in the app', type: 'checkbox' },
      { name: 'email', label: 'Send by email', type: 'checkbox' },
    ],
  },
]
