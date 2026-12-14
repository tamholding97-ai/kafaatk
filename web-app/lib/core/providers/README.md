# Providers Directory

This directory contains all **app-level state management providers** using the Provider package.

## 📁 Structure

```
lib/core/providers/
├── README.md
├── providers.dart          # Barrel file - exports all providers
├── auth_provider.dart      # Authentication state management
├── home_provider.dart      # Home screen state management
└── locale_provider.dart    # Localization state management
```

## ✅ Correct Usage

### 1. **App-Level Registration (main.dart)**
All providers should be registered at the app level in `main.dart`:

```dart
MultiProvider(
  providers: [
    ChangeNotifierProvider(create: (_) => AuthProvider()),
    ChangeNotifierProvider(create: (_) => HomeProvider()),
    ChangeNotifierProvider(create: (_) => LocaleProvider()),
  ],
  child: const MyApp(),
)
```

### 2. **Accessing Providers in UI**
Use `context.read<T>()` for one-time access (like button clicks):

```dart
onTap: () {
  context.read<AuthProvider>().login(context);
}
```

Use `context.watch<T>()` for reactive UI updates:

```dart
final authProvider = context.watch<AuthProvider>();
if (authProvider.isLoading) {
  return CircularProgressIndicator();
}
```

### 3. **Import Pattern**
```dart
import 'package:on_hrm/core/providers/auth.dart';
// OR use the barrel file
import 'package:on_hrm/core/providers/providers.dart';
```

## ❌ Anti-Patterns (DO NOT DO)

### 1. **Creating Providers Locally**
```dart
// ❌ WRONG - Creates a new instance locally
ChangeNotifierProvider(
  create: (context) => AuthProvider(),
  child: LoginScreen(),
)
```

### 2. **Placing Providers in Page Folders**
```dart
// ❌ WRONG LOCATION
lib/page/auth/login/provider/login_provider.dart  // DON'T DO THIS
```

### 3. **Not Using Centralized State**
```dart
// ❌ WRONG - State won't persist across screens
class LoginScreen extends StatefulWidget {
  // Using local state instead of provider
}
```

## 📝 Naming Conventions

- Provider files: `feature_provider.dart` (e.g., `auth_provider.dart`)
- Provider classes: `FeatureProvider` (e.g., `AuthProvider`)
- Use descriptive names based on feature/domain, not screen names

## 🎯 Best Practices

1. ✅ **Single Responsibility**: Each provider handles one domain/feature
2. ✅ **App-Level Registration**: Register once in `main.dart`
3. ✅ **Centralized Location**: Keep all providers in `lib/core/providers/`
4. ✅ **Dispose Resources**: Always dispose controllers and listeners
5. ✅ **Error Handling**: Handle errors and expose error states
6. ✅ **Loading States**: Provide loading indicators for async operations

## 📚 Provider Examples

### AuthProvider
Handles authentication state across the entire app.

**Features:**
- Login/Logout
- Token management
- Error handling
- Loading states

### HomeProvider
Manages home screen state (check-in/out, working time, etc.)

**Features:**
- Check-in/out status
- Working time tracking
- Tab selection

### LocaleProvider
Manages app localization preferences.

**Features:**
- Language switching
- Locale persistence

