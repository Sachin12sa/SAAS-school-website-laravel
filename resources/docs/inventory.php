<?php

/* Inventory Module — transcribed from Documantation/MODULES/inventory_user_guide.py */

return [
    'intro' => 'The Inventory module tracks everything the school owns and consumes — stationery, lab supplies, uniforms, equipment — across one or more stores. It manages suppliers, purchases, issues to staff, sales, stock levels and adjustments, and it posts purchase/sale values to your accounting ledger automatically. It is enabled by the <b>Inventory</b> add-on. This guide covers the full admin/store-keeper workflow.',
    'sections' => [
        ['id' => 'overview', 'title' => 'Overview & Setup Order', 'blocks' => [
            ['p', 'Open <b>Inventory</b> from the admin menu. Build the foundations first, then run day-to-day purchases, issues and sales.'],
            ['steps', [
                '<b>Set up the basics</b> — create categories, units of measure, store locations and suppliers.',
                '<b>Add products</b> — register each item with its category, unit and store.',
                '<b>Bring stock in</b> — raise purchase requests and receive deliveries to add stock.',
                '<b>Move stock out</b> — issue items to staff, sell items, and adjust for loss/damage.',
            ]],
            ['note', 'info', 'The Inventory dashboard shows total stock value, low-stock items and recent movements — your daily store overview.'],
        ]],
        ['id' => 'setup-basics', 'title' => 'Categories, Units, Stores & Suppliers', 'blocks' => [
            ['table', ['Setup item', 'What it is'], [
                ['Categories', 'Groupings for products (Stationery, Lab, Sports, Cleaning…).'],
                ['Units', 'Units of measure (piece, box, kg, litre) products are counted in.'],
                ['Stores', 'Physical store locations; stock is tracked per store.'],
                ['Suppliers', 'Vendors you buy from, used on purchases.'],
            ]],
            ['note', 'tip', '<b>Why set these up first?</b> Products attach to a category, unit and store, and purchases attach to a supplier. Defining these once keeps every product and transaction consistent and your reports meaningful.'],
        ]],
        ['id' => 'products', 'title' => 'Products', 'blocks' => [
            ['steps', [
                '<b>Add a product</b> — Inventory → Products. Name it, choose its category, unit and store, and set a reorder/low-stock level.',
                '<b>Track stock</b> — each product shows its current quantity on hand, updated by every purchase, issue, sale and adjustment.',
                '<b>Watch low stock</b> — products at or below their reorder level are flagged so you can restock in time.',
            ]],
        ]],
        ['id' => 'purchases', 'title' => 'Purchases — Request & Receive', 'blocks' => [
            ['p', 'Buying stock is a two-step flow so what was ordered and what arrived are both recorded.'],
            ['steps', [
                '<b>Raise a purchase request</b> — Inventory → Purchases. Pick the supplier and add the products and quantities you want to buy.',
                '<b>Receive the delivery</b> — when goods arrive, <b>Receive</b> the purchase: confirm quantities and price. Stock is added and the purchase value posts to the ledger.',
                '<b>Record payment</b> — log payment to the supplier (full or partial) against the purchase.',
            ]],
            ['note', 'tip', 'Receiving a purchase is what actually increases stock and creates the accounting entry — a request on its own does not change stock.'],
        ]],
        ['id' => 'issues', 'title' => 'Issuing Stock', 'blocks' => [
            ['p', 'Inventory → <b>Issues</b> hands stock out internally — e.g. lab supplies to a teacher or cleaning items to support staff.'],
            ['steps', [
                '<b>Create an issue</b> — choose the recipient (you can filter staff by designation), the products and quantities. Stock decreases.',
                '<b>Return unused items</b> — if items come back, record a <b>return</b> against the issue and stock is restored.',
            ]],
        ]],
        ['id' => 'sales', 'title' => 'Sales', 'blocks' => [
            ['p', 'Inventory → <b>Sales</b> records items sold (e.g. uniforms or books to students). A sale reduces stock and posts the sale value to the ledger, with payment recorded against it.'],
            ['note', 'success', 'Sales and purchases both feed Office Accounting automatically, so inventory movements show up in your financial statements without re-entry.'],
        ]],
        ['id' => 'adjustments', 'title' => 'Stock Adjustments', 'blocks' => [
            ['p', 'Reality and records can drift — breakage, loss, or a counting error. Use <b>Adjust Stock</b> on a product to correct its quantity up or down with a reason, so your on-hand figure stays honest.'],
            ['note', 'warning', 'Always adjust with a reason rather than quietly editing — the adjustment trail explains any difference between deliveries, issues and the count on the shelf.'],
        ]],
        ['id' => 'reports', 'title' => 'Reports & Accounting Link', 'blocks' => [
            ['p', 'Reports → <b>Inventory Stock</b> shows current stock and value across stores. Because purchases and sales post to the ledger, inventory also appears in your Office Accounting statements.'],
            ['table', ['Movement', 'Effect on stock', 'Effect on accounts'], [
                ['Receive purchase', 'Increases', 'Posts purchase value to ledger'],
                ['Issue (internal)', 'Decreases', 'Consumption (no sale)'],
                ['Return issue', 'Increases', '—'],
                ['Sale', 'Decreases', 'Posts sale value to ledger'],
                ['Adjustment', 'Up or down', 'Corrects on-hand figure'],
            ]],
        ]],
    ],
];
