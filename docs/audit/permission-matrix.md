# Permission Matrix (T-PERM-2)

The permission matrix has been expanded to **all 25 roles** and **743 route-method entries** across **27 modules**, split by module under [`docs/audit/permission-matrix/README.md`](permission-matrix/README.md).

- Regenerate: `php scripts/generate-permission-matrix.php`
- Verify: `php artisan test --filter=PermissionMatrixTest`
