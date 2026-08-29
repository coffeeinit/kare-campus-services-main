# Laravel Route and View Audit

- Route declarations in `routes/web.php`: **227**
- Routes still using `ModulePageController` placeholders: **47**
- Routes pointing to concrete controllers/closures: **180**
- Blade templates: **74**

## Identity administration

| Capability | Route/view status |
|---|---|
| Student list and filter | Real `IdentityAdministrationController@index` and `administration/identities/index.blade.php` |
| Create student | Real GET/POST routes, validation, StudentProfile, StudentIdentity, and common `student` role |
| Create staff | Real GET/POST routes, validation, StaffProfile, StaffIdentity, and explicit multi-role assignment |
| Identity detail | Real user detail route and Blade view |
| Staff role update | Real PUT route; rejects common `student` role |

## Placeholder classification

The remaining placeholder routes are not counted as completed implementations. They require their own controllers and views before full parity can be claimed. The route list and file coverage ledgers remain authoritative.
