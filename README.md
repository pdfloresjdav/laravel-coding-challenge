# Laravel Coding Challenges Package

A collection of three powerful Laravel components that demonstrate advanced PHP/Laravel patterns and best practices.

## 📋 Table of Contents

- [Installation](#installation)
- [Components](#components)
  - [1. Dynamic Rule Engine (RuleEvaluator)](#1-dynamic-rule-engine-ruleevaluator)
  - [2. Nested Eloquent Search Filter (NestedFilter)](#2-nested-eloquent-search-filter-nestedfilter)
  - [3. State Machine Trait (StateMachine)](#3-state-machine-trait-statemachine)
- [Testing](#testing)
- [API Documentation](#api-documentation)
- [Examples](#examples)
- [Contributing](#contributing)

## 🚀 Installation

1. Copy the files to your Laravel project:
   ```bash
   # Copy services
   cp app/Services/RuleEvaluator.php your-project/app/Services/
   cp app/Services/NestedFilter.php your-project/app/Services/
   
   # Copy trait
   cp app/Traits/StateMachine.php your-project/app/Traits/
   
   # Copy events
   cp app/Events/ModelTransitioning.php your-project/app/Events/
   cp app/Events/ModelTransitioned.php your-project/app/Events/
   
   # Copy tests
   cp tests/Unit/RuleEvaluatorTest.php your-project/tests/Unit/
   cp tests/Unit/NestedFilterTest.php your-project/tests/Unit/
   cp tests/Unit/StateMachineTest.php your-project/tests/Unit/
   ```

2. Run the tests to ensure everything works:
   ```bash
   php artisan test
   ```

## 🧩 Components

### 1. Dynamic Rule Engine (RuleEvaluator)

A flexible rule evaluation system that dynamically checks if a user can perform actions based on JSON rules stored in the database.

#### Features
- ✅ Support for common operators: `==`, `!=`, `in`, `not_in`, `>`, `<`, `contains`
- ✅ Nested attribute access using dot notation
- ✅ Type-safe comparisons
- ✅ Exception handling for unsupported operators

#### Basic Usage

```php
use App\Services\RuleEvaluator;

$evaluator = new RuleEvaluator();

// Define rules
$rules = [
    ['field' => 'role', 'operator' => '==', 'value' => 'staff'],
    ['field' => 'email_verified_at', 'operator' => '!=', 'value' => null],
    ['field' => 'profile.age', 'operator' => '>', 'value' => 18]
];

// Evaluate rules against a user
$canAccess = $evaluator->evaluate($user, $rules);
```

#### Supported Operators

| Operator | Description | Example |
|----------|-------------|---------|
| `==` | Equality | `['field' => 'role', 'operator' => '==', 'value' => 'admin']` |
| `!=` | Inequality | `['field' => 'status', 'operator' => '!=', 'value' => 'banned']` |
| `in` | Value in array | `['field' => 'role', 'operator' => 'in', 'value' => ['admin', 'staff']]` |
| `not_in` | Value not in array | `['field' => 'role', 'operator' => 'not_in', 'value' => ['guest']]` |
| `>` | Greater than | `['field' => 'age', 'operator' => '>', 'value' => 18]` |
| `<` | Less than | `['field' => 'score', 'operator' => '<', 'value' => 100]` |
| `contains` | String contains | `['field' => 'email', 'operator' => 'contains', 'value' => '@company.com']` |

#### Advanced Examples

```php
// Complex rule set for admin access
$adminRules = [
    ['field' => 'role', 'operator' => 'in', 'value' => ['admin', 'super_admin']],
    ['field' => 'email_verified_at', 'operator' => '!=', 'value' => null],
    ['field' => 'profile.security_clearance', 'operator' => '==', 'value' => 'high'],
    ['field' => 'last_login_at', 'operator' => '>', 'value' => now()->subDays(30)]
];

$isAdmin = $evaluator->evaluate($user, $adminRules);
```

### 2. Nested Eloquent Search Filter (NestedFilter)

A flexible filtering system that applies filters across multiple Eloquent model relationships using dot notation.

#### Features
- ✅ Dot notation for relationship filtering
- ✅ Automatic `whereHas()` for relationships
- ✅ Direct model field filtering
- ✅ Query builder chaining support

#### Basic Usage

```php
use App\Services\NestedFilter;

// Filter appointments with specific criteria
$filters = [
    'patient.name' => 'John Doe',
    'location.city' => 'Dallas',
    'status' => 'confirmed'
];

$appointments = NestedFilter::apply(Appointment::query(), $filters)->get();
```

#### Advanced Examples

```php
// Complex filtering with multiple relationships
$filters = [
    'user.profile.role' => 'admin',
    'category.name' => 'urgent',
    'created_at' => '2024-01-01',
    'tags.name' => 'important'
];

$tasks = NestedFilter::apply(Task::query(), $filters)
    ->orderBy('created_at', 'desc')
    ->paginate(15);

// Mix with other query methods
$results = NestedFilter::apply(Order::query(), $filters)
    ->where('total', '>', 100)
    ->with(['customer', 'items'])
    ->get();
```

### 3. State Machine Trait (StateMachine)

A lightweight state machine implementation for Eloquent models with validation and event triggering.

#### Features
- ✅ State validation before transitions
- ✅ Event triggering for before/after transitions
- ✅ Automatic model saving
- ✅ Exception handling for invalid transitions

#### Basic Usage

```php
use App\Traits\StateMachine;

class Order extends Model
{
    use StateMachine;
    
    // Define possible states and transitions
    public static $states = [
        'draft' => ['submitted', 'cancelled'],
        'submitted' => ['approved', 'rejected', 'draft'],
        'approved' => ['completed', 'cancelled'],
        'rejected' => ['draft'],
        'completed' => [],
        'cancelled' => []
    ];
}

// Use the state machine
$order = Order::find(1);
$order->state = 'draft';

// Valid transition
$order->transitionTo('submitted');

// Invalid transition - throws exception
try {
    $order->transitionTo('completed'); // Exception!
} catch (Exception $e) {
    echo $e->getMessage(); // "Invalid transition: draft -> completed"
}
```

#### Event Handling

```php
use App\Events\ModelTransitioning;
use App\Events\ModelTransitioned;

// Listen to state transition events
Event::listen(ModelTransitioning::class, function ($event) {
    Log::info("Order {$event->model->id} transitioning from {$event->fromState} to {$event->toState}");
    
    // Perform validation, send notifications, etc.
});

Event::listen(ModelTransitioned::class, function ($event) {
    // Update audit logs, send notifications, etc.
    AuditLog::create([
        'model_type' => get_class($event->model),
        'model_id' => $event->model->id,
        'action' => 'state_transition',
        'from_state' => $event->fromState,
        'to_state' => $event->toState,
        'user_id' => auth()->id()
    ]);
});
```

#### Advanced State Machine Example

```php
class Document extends Model
{
    use StateMachine;
    
    public static $states = [
        'draft' => ['review', 'archived'],
        'review' => ['approved', 'rejected', 'draft'],
        'approved' => ['published', 'archived'],
        'rejected' => ['draft', 'archived'],
        'published' => ['archived'],
        'archived' => []
    ];
    
    // Custom transition method with additional logic
    public function publish()
    {
        if ($this->state !== 'approved') {
            throw new Exception('Document must be approved before publishing');
        }
        
        $this->transitionTo('published');
        
        // Additional publishing logic
        $this->published_at = now();
        $this->save();
    }
}
```

## 🧪 Testing

Run the comprehensive test suite:

```bash
# Run all tests
php artisan test

# Run specific test classes
php artisan test --filter=RuleEvaluatorTest
php artisan test --filter=NestedFilterTest
php artisan test --filter=StateMachineTest

# Run with coverage
php artisan test --coverage
```

### Test Coverage

The test suite includes:
- ✅ All operator functionality for RuleEvaluator
- ✅ Edge cases and error handling
- ✅ Relationship filtering for NestedFilter
- ✅ State transition validation for StateMachine
- ✅ Event triggering verification
- ✅ Exception handling tests

## 📚 API Documentation

### RuleEvaluator

#### `evaluate(User $user, array $rules): bool`

Evaluates a set of rules against a user model.

**Parameters:**
- `$user` - The user model to evaluate rules against
- `$rules` - Array of rule definitions

**Returns:** `bool` - True if all rules pass, false otherwise

**Throws:** `InvalidArgumentException` - When an unsupported operator is provided

### NestedFilter

#### `apply(Builder $query, array $filters): Builder`

Applies filters to an Eloquent query builder.

**Parameters:**
- `$query` - The Eloquent query builder instance
- `$filters` - Associative array of field => value pairs

**Returns:** `Builder` - The modified query builder for method chaining

### StateMachine

#### `transitionTo(string $newState): void`

Transitions the model to a new state.

**Parameters:**
- `$newState` - The target state to transition to

**Throws:** `Exception` - When the transition is not allowed

## 🎯 Examples

### Complete Workflow Example

```php
// 1. Check if user can access a feature using RuleEvaluator
$accessRules = [
    ['field' => 'role', 'operator' => 'in', 'value' => ['admin', 'staff']],
    ['field' => 'email_verified_at', 'operator' => '!=', 'value' => null]
];

$evaluator = new RuleEvaluator();
if (!$evaluator->evaluate($user, $accessRules)) {
    abort(403, 'Access denied');
}

// 2. Filter orders using NestedFilter
$filters = [
    'customer.name' => 'John Doe',
    'status' => 'pending',
    'items.category' => 'electronics'
];

$orders = NestedFilter::apply(Order::query(), $filters)
    ->with(['customer', 'items'])
    ->paginate(20);

// 3. Update order state using StateMachine
foreach ($orders as $order) {
    if ($order->canBeProcessed()) {
        $order->transitionTo('processing');
    }
}
```

### Integration with Laravel Policies

```php
class OrderPolicy
{
    public function update(User $user, Order $order)
    {
        $rules = [
            ['field' => 'role', 'operator' => 'in', 'value' => ['admin', 'manager']],
            ['field' => 'id', 'operator' => '==', 'value' => $order->assigned_to]
        ];
        
        return (new RuleEvaluator())->evaluate($user, $rules);
    }
}
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Add tests for new functionality
4. Ensure all tests pass
5. Submit a pull request

## 📄 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

**Note:** This package is designed for Laravel 8+ and PHP 8.0+. Make sure your environment meets these requirements.
