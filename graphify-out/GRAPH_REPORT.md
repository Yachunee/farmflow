# Graph Report - farmflow  (2026-12-04)

## Corpus Check
- 174 files · ~32,625 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 22 file(s) not represented in the graph (top: (none) 17, .example 1, .neon 1)

## Summary
- 996 nodes · 2338 edges · 81 communities (39 shown, 42 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 22 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Button
- package.json
- FarmLocation
- Illuminate\Database\Eloquent\Factories\HasFactory
- cn
- dependencies
- app-sidebar.tsx
- sidebar.tsx
- IrrigationMode
- Illuminate\Database\Eloquent\Factories\Factory
- Device
- User
- FarmCrudTest.php
- AppServiceProvider.php
- DeviceSensor
- Farm
- app-header.tsx
- compilerOptions
- Inertia\Response
- web.php
- Illuminate\Database\Schema\Blueprint
- utils.ts
- app-layout.tsx
- Illuminate\Foundation\Http\FormRequest
- scripts
- UserFactory.php
- ResetUserPassword.php
- FarmDashboardController.php
- Illuminate\Http\Request
- require-dev
- HandleInertiaRequests.php
- bootstrap/app.php
- composer.json
- Illuminate\Http\RedirectResponse
- Illuminate\Database\Migrations\Migration
- Illuminate\Support\Facades\Schema
- Illuminate\Database\Seeder
- RbacTest.php
- sheet.tsx
- SensorType
- Crop
- require
- UserFactory
- use-appearance.tsx
- global.d.ts
- UserRequest
- config
- Pest.php
- UpdateUserProfileInformation.php
- 0001_01_01_000000_create_users_table.php
- DeviceStatus
- psr-4
- 0001_01_01_000001_create_cache_table.php
- 2026_12_03_013511_add_farm_columns_to_users_table.php
- UserStatus
- 2026_12_03_013500_create_crops_table.php
- 2026_12_03_013501_create_location_crops_table.php
- 2026_12_03_013502_create_devices_table.php
- 2026_12_03_013503_create_device_sensors_table.php
- 2026_12_03_013504_create_sensor_readings_table.php
- 2026_12_03_013505_create_irrigation_settings_table.php
- 2026_12_03_013506_create_watering_schedules_table.php
- 2026_12_03_013507_create_watering_logs_table.php
- 2026_12_03_013510_create_irrigation_recommendations_table.php
- extra

## God Nodes (most connected - your core abstractions)
1. `cn()` - 128 edges
2. `User` - 45 edges
3. `Button` - 43 edges
4. `react` - 40 edges
5. `FarmLocation` - 39 edges
6. `Device` - 32 edges
7. `lucide-react` - 30 edges
8. `Page()` - 30 edges
9. `Field()` - 27 edges
10. `Input` - 27 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `User`  [EXTRACTED]
  database/factories/UserFactory.php → app/Models/User.php
- `{closure#2}()` --references--> `DeviceSensor`  [EXTRACTED]
  app/Http/Controllers/Admin/DeviceController.php → app/Models/DeviceSensor.php
- `BreadcrumbEllipsis()` --calls--> `cn()`  [EXTRACTED]
  resources/js/components/ui/breadcrumb.tsx → resources/js/lib/utils.ts
- `DialogFooter()` --calls--> `cn()`  [EXTRACTED]
  resources/js/components/ui/dialog.tsx → resources/js/lib/utils.ts
- `SheetHeader()` --calls--> `cn()`  [EXTRACTED]
  resources/js/components/ui/sheet.tsx → resources/js/lib/utils.ts

## Import Cycles
- None detected.

## Communities (81 total, 42 thin omitted)

### Community 0 - "Button"
Cohesion: 0.06
Nodes (93): @inertiajs/react, lucide-react, @radix-ui/react-dialog, @radix-ui/react-slot, react, recharts, axis, COLORS (+85 more)

### Community 1 - "package.json"
Cohesion: 0.05
Nodes (44): devDependencies, @laravel/vite-plugin-wayfinder, oxc-transform-react, @types/node, vite-plus, optionalDependencies, @laravel/multiplex, lightningcss-linux-x64-gnu (+36 more)

### Community 2 - "FarmLocation"
Cohesion: 0.09
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), {closure#7}(), LocationController, LocationRequest, FarmLocation

### Community 3 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.10
Nodes (8): DeviceCommand, IrrigationRecommendation, IrrigationSetting, WateringSchedule, WeatherRecord, DeviceCommandFactory, DeviceSensorFactory, IrrigationSettingFactory

### Community 4 - "cn"
Cohesion: 0.12
Nodes (27): @radix-ui/react-dropdown-menu, @radix-ui/react-select, AvatarImage, CardContent, CardDescription, CardFooter, CardHeader, CardTitle (+19 more)

### Community 5 - "dependencies"
Cohesion: 0.07
Nodes (30): dependencies, class-variance-authority, clsx, concurrently, @inertiajs/react, @inertiajs/vite, laravel-vite-plugin, lucide-react (+22 more)

### Community 6 - "app-sidebar.tsx"
Cohesion: 0.15
Nodes (21): AppSidebar(), NavUser(), roleLabel, Avatar, AvatarFallback, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel (+13 more)

### Community 7 - "sidebar.tsx"
Cohesion: 0.09
Nodes (18): @radix-ui/react-separator, Separator, SidebarContext, SidebarGroupAction, SidebarGroupContent, SidebarInput, SidebarMenuAction, SidebarMenuBadge (+10 more)

### Community 8 - "IrrigationMode"
Cohesion: 0.11
Nodes (7): IrrigationMode, Auto, Manual, Off, {closure#8}(), WateringLog, WateringLogFactory

### Community 9 - "Illuminate\Database\Eloquent\Factories\Factory"
Cohesion: 0.13
Nodes (5): DeviceFactory, FarmLocationFactory, IrrigationRecommendationFactory, WateringScheduleFactory, WeatherRecordFactory

### Community 10 - "Device"
Cohesion: 0.21
Nodes (7): {closure#1}(), {closure#1}(), {closure#2}(), DeviceController, {closure#2}(), DeviceRequest, Device

### Community 11 - "User"
Cohesion: 0.16
Nodes (3): {closure#2}(), User, FarmLocationPolicy

### Community 13 - "AppServiceProvider.php"
Cohesion: 0.16
Nodes (3): AppServiceProvider, {closure#1}(), FortifyServiceProvider

### Community 14 - "DeviceSensor"
Cohesion: 0.17
Nodes (4): DeviceSensorController, {closure#3}(), DeviceSensorRequest, DeviceSensor

### Community 16 - "app-header.tsx"
Cohesion: 0.27
Nodes (13): AppHeader(), DeviceStatusPill(), ThemeToggle(), AppLogo(), AppLogoIcon(), Breadcrumb, BreadcrumbEllipsis(), BreadcrumbItem (+5 more)

### Community 17 - "compilerOptions"
Cohesion: 0.12
Nodes (15): compilerOptions, allowJs, esModuleInterop, forceConsistentCasingInFileNames, isolatedModules, jsx, module, moduleResolution (+7 more)

### Community 18 - "Inertia\Response"
Cohesion: 0.22
Nodes (4): DashboardController, Controller, DeviceStatusController, FarmProfileController

### Community 20 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.21
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 21 - "utils.ts"
Cohesion: 0.16
Nodes (11): class-variance-authority, clsx, @radix-ui/react-label, @radix-ui/react-switch, tailwind-merge, Badge(), BadgeProps, badgeVariants (+3 more)

### Community 22 - "app-layout.tsx"
Cohesion: 0.25
Nodes (11): sonner, MobileBottomNav(), TabIcon(), PageProps, SidebarInset, SidebarProvider, Toaster(), AppLayout() (+3 more)

### Community 24 - "scripts"
Cohesion: 0.15
Nodes (13): scripts, ci:check, dev, lint, lint:check, post-autoload-dump, post-create-project-cmd, post-root-package-install (+5 more)

### Community 26 - "ResetUserPassword.php"
Cohesion: 0.23
Nodes (3): PasswordValidationRules, ResetUserPassword, UpdateUserPassword

### Community 27 - "FarmDashboardController.php"
Cohesion: 0.20
Nodes (3): {closure#3}(), SensorReading, SensorReadingFactory

### Community 28 - "Illuminate\Http\Request"
Cohesion: 0.24
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}()

### Community 29 - "require-dev"
Cohesion: 0.17
Nodes (12): require-dev, fakerphp/faker, larastan/larastan, laravel/boost, laravel/pail, laravel/pao, laravel/pint, laravel/sail (+4 more)

### Community 30 - "HandleInertiaRequests.php"
Cohesion: 0.24
Nodes (3): {closure#1}(), {closure#3}(), HandleInertiaRequests

### Community 31 - "bootstrap/app.php"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 32 - "composer.json"
Cohesion: 0.18
Nodes (10): autoload-dev, psr-4, description, keywords, license, minimum-stability, name, Tests\\ (+2 more)

### Community 39 - "sheet.tsx"
Cohesion: 0.28
Nodes (8): SheetContent, SheetContentProps, SheetDescription, SheetFooter(), SheetHeader(), SheetOverlay, SheetTitle, sheetVariants

### Community 40 - "SensorType"
Cohesion: 0.29
Nodes (6): SensorType, Humidity, SoilMoisture, Temperature, WaterLevel, {closure#3}()

### Community 42 - "require"
Cohesion: 0.25
Nodes (8): require, inertiajs/inertia-laravel, laravel/fortify, laravel/framework, laravel/tinker, laravel/wayfinder, php, spatie/laravel-permission

### Community 44 - "use-appearance.tsx"
Cohesion: 0.50
Nodes (6): Appearance, applyAppearance(), initializeTheme(), prefersDark(), savedAppearance(), useAppearance()

### Community 45 - "global.d.ts"
Cohesion: 0.32
Nodes (6): Auth, User, InertiaConfig, @inertiajs/core, InputHTMLAttributes, react

### Community 47 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 52 - "0001_01_01_000000_create_users_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 53 - "DeviceStatus"
Cohesion: 0.40
Nodes (4): DeviceStatus, Active, Disabled, Maintenance

### Community 54 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 58 - "UserStatus"
Cohesion: 0.50
Nodes (3): UserStatus, Active, Inactive

### Community 70 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

## Knowledge Gaps
- **26 isolated node(s):** `Active`, `Maintenance`, `Disabled`, `Auto`, `Manual` (+21 more)
  These have ≤1 connection - possible missing edges. (Counts symbols only; 381 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **42 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `AdminCrudTest.php`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `Illuminate\Database\Seeder`, `RbacTest.php`, `UserFactory`, `FarmCrudTest.php`, `UserRequest`, `DeviceSensor`, `Inertia\Response`, `UpdateUserProfileInformation.php`, `AuthTest.php`, `Illuminate\Foundation\Http\FormRequest`, `UserFactory.php`, `ResetUserPassword.php`, `Illuminate\Http\Request`, `HandleInertiaRequests.php`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **What connects `Active`, `Maintenance`, `Disabled` to the rest of the system?**
  _26 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Button` be split into smaller, more focused modules?**
  _Cohesion score 0.05840638235004432 - nodes in this community are weakly interconnected._
- **Why does `cn()` connect `cn` to `Button`, `app-sidebar.tsx`, `sidebar.tsx`, `sheet.tsx`, `app-header.tsx`, `utils.ts`, `app-layout.tsx`?**
  _High betweenness centrality (0.038) - this node is a cross-community bridge._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.04830917874396135 - nodes in this community are weakly interconnected._
- **Why does `FarmLocation` connect `FarmLocation` to `AdminCrudTest.php`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `RbacTest.php`, `IrrigationMode`, `Illuminate\Database\Eloquent\Factories\Factory`, `User`, `FarmCrudTest.php`, `Farm`, `Inertia\Response`, `Illuminate\Foundation\Http\FormRequest`, `FarmDashboardController.php`?**
  _High betweenness centrality (0.028) - this node is a cross-community bridge._
- **Should `FarmLocation` be split into smaller, more focused modules?**
  _Cohesion score 0.09176788124156546 - nodes in this community are weakly interconnected._