### Migrations
```
pa down:table companies
```

### SQL Query
```
delete from `inventories` where product_id is null;
```

### Use after sync:permissions --fresh
INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`) VALUES ('1', 'Modules\\Admin\\Entities\\User', '1');

### Orders
`UPDATE orders SET tax_amount = grand_total * 0.10;`
`UPDATE orders SET sub_total = grand_total`