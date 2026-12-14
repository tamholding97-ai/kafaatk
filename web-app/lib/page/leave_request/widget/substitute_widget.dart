import 'package:flutter/material.dart';
import 'package:easy_localization/easy_localization.dart';
import 'package:on_hrm/core/constants/app_card.dart';
import 'package:on_hrm/core/constants/app_colors.dart';
import 'package:on_hrm/core/constants/app_images.dart';
import 'package:on_hrm/core/constants/app_text_styles.dart';
import 'package:on_hrm/core/models/leave/users_response.dart';
import 'package:on_hrm/core/providers/users/users_provider.dart';
import 'package:provider/provider.dart';

/// Professional Dynamic Substitute Widget
///
/// Features:
/// - Fetches users from API with loading states
/// - Displays users with avatar and designation
/// - Search functionality for large user lists
/// - Professional error handling and retry mechanism
/// - Smooth animations and transitions
class SubstituteWidget extends StatefulWidget {
  const SubstituteWidget({super.key});

  @override
  State<SubstituteWidget> createState() => _SubstituteWidgetState();
}

class _SubstituteWidgetState extends State<SubstituteWidget>
    with SingleTickerProviderStateMixin {
  late AnimationController _animationController;
  late Animation<double> _fadeAnimation;
  final TextEditingController _searchController = TextEditingController();
  final FocusNode _searchFocusNode = FocusNode();
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      duration: const Duration(milliseconds: 300),
      vsync: this,
    );
    _fadeAnimation = Tween<double>(begin: 0.0, end: 1.0).animate(
      CurvedAnimation(parent: _animationController, curve: Curves.easeInOut),
    );
    _animationController.forward();
  }

  @override
  void dispose() {
    _searchController.dispose();
    _searchFocusNode.dispose();
    _animationController.dispose();
    super.dispose();
  }


  @override
  Widget build(BuildContext context) {
    return FadeTransition(
      opacity: _fadeAnimation,
      child: Consumer<UsersProvider>(
        builder: (context, usersProvider, child) {
          final allUsers = usersProvider.usersData ?? [];
          final selectedSubstitute = usersProvider.selectedSubstitute;
          
          // Filter users based on search query
          // Initially shows all employees, then shows filtered results when searching
          final filteredUsers = _filterUsers(allUsers, _searchQuery, selectedSubstitute);

          // Show loading state with shimmer effect
          if (usersProvider.isLoading) {
            return _buildLoadingState();
          }

          // Show error state
          if (usersProvider.errorMessage != null) {
            return _buildErrorState(usersProvider);
          }

          // Show empty state
          if (allUsers.isEmpty) {
            return _buildEmptyState();
          }

          // Show dropdown with users
          return _buildDropdown(allUsers, filteredUsers, selectedSubstitute, usersProvider);
        },
      ),
    );
  }

  /// Filters users based on search query (name, designation, department)
  /// When search is empty, returns all users
  /// When search has text, returns filtered results
  List<UserData> _filterUsers(List<UserData> users, String query, UserData? selectedUser) {
    // If search is empty, show all employees
    if (query.isEmpty) return users;
    
    // Filter based on search query
    final lowerQuery = query.toLowerCase();
    final filtered = users.where((user) {
      final name = (user.name ?? '').toLowerCase();
      final designation = (user.designation ?? '').toLowerCase();
      final department = (user.department ?? '').toLowerCase();
      final email = (user.email ?? '').toLowerCase();
      
      return name.contains(lowerQuery) ||
          designation.contains(lowerQuery) ||
          department.contains(lowerQuery) ||
          email.contains(lowerQuery);
    }).toList();
    
    // Always include selected user in the list if it exists (even if filtered out)
    if (selectedUser != null) {
      final selectedId = selectedUser.id;
      final hasSelected = filtered.any((user) => user.id == selectedId);
      if (!hasSelected) {
        return [selectedUser, ...filtered];
      }
    }
    
    return filtered;
  }

  /// Builds professional loading state
  Widget _buildLoadingState() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 12,
      children: [
        Row(
          children: [
            Text("substitute".tr(), style: AppTextStyles.heading3),
            const SizedBox(width: 8),
            Text(
              'optional'.tr(),
              style: AppTextStyles.caption.copyWith(
                color: AppColors.grey,
                fontSize: 12,
              ),
            ),
          ],
        ),
        AppCard(
          radiuss: BorderRadius.circular(8),
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
          child: Row(
            children: [
              SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(
                  strokeWidth: 2.5,
                  valueColor: AlwaysStoppedAnimation<Color>(AppColors.blue),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'loading_substitutes'.tr(),
                      style: AppTextStyles.body1.copyWith(
                        color: AppColors.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'please_wait'.tr(),
                      style: AppTextStyles.caption.copyWith(
                        color: AppColors.grey,
                        fontSize: 11,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  /// Builds professional error state
  Widget _buildErrorState(UsersProvider usersProvider) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 12,
      children: [
        Row(
          children: [
            Text("substitute".tr(), style: AppTextStyles.heading3),
            const SizedBox(width: 8),
            Text(
              'optional'.tr(),
              style: AppTextStyles.caption.copyWith(
                color: AppColors.grey,
                fontSize: 12,
              ),
            ),
          ],
        ),
        AppCard(
          radiuss: BorderRadius.circular(8),
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: AppColors.errorColor.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Icon(
                      Icons.error_outline_rounded,
                      color: AppColors.errorColor,
                      size: 20,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'failed_to_load'.tr(),
                          style: AppTextStyles.body1.copyWith(
                            fontWeight: FontWeight.w600,
                            color: AppColors.errorColor,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          usersProvider.errorMessage!,
                          style: AppTextStyles.caption.copyWith(
                            color: AppColors.grey,
                            fontSize: 12,
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  onPressed: () => usersProvider.refreshUsers(),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.blue,
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                    elevation: 0,
                  ),
                  icon: const Icon(Icons.refresh_rounded, size: 18),
                  label: Text(
                    'retry'.tr(),
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.w600),
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  /// Builds professional empty state
  Widget _buildEmptyState() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 12,
      children: [
        Row(
          children: [
            Text("substitute".tr(), style: AppTextStyles.heading3),
            const SizedBox(width: 8),
            Text(
              'optional'.tr(),
              style: AppTextStyles.caption.copyWith(
                color: AppColors.grey,
                fontSize: 12,
              ),
            ),
          ],
        ),
        AppCard(
          radiuss: BorderRadius.circular(8),
          padding: const EdgeInsets.all(20),
          child: Center(
            child: Column(
              children: [
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: AppColors.grey.withValues(alpha: 0.1),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    Icons.people_outline_rounded,
                    color: AppColors.grey,
                    size: 32,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  'no_substitutes_available'.tr(),
                  style: AppTextStyles.body1.copyWith(
                    fontWeight: FontWeight.w600,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'you_can_skip_this_step'.tr(),
                  style: AppTextStyles.caption.copyWith(
                    color: AppColors.grey,
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  /// Shows custom dropdown with search field inside
  void _showCustomDropdown(
    BuildContext context,
    List<UserData> allUsers,
    List<UserData> filteredUsers,
    UserData? selectedSubstitute,
    UsersProvider usersProvider,
  ) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;
    
    // Clear search when opening
    _searchController.clear();
    setState(() {
      _searchQuery = '';
    });

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      barrierColor: Colors.black.withValues(alpha: 0.5),
      builder: (context) => StatefulBuilder(
        builder: (context, setModalState) {
          // Recalculate filtered users for the modal
          final currentFiltered = _filterUsers(allUsers, _searchQuery, selectedSubstitute);
          
          return DraggableScrollableSheet(
            initialChildSize: 0.7,
            minChildSize: 0.5,
            maxChildSize: 0.95,
            builder: (context, scrollController) => Container(
              decoration: BoxDecoration(
                color: theme.cardColor,
                borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Handle bar
                  Container(
                    margin: const EdgeInsets.only(top: 12, bottom: 8),
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: AppColors.grey.withValues(alpha: 0.3),
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                  // Search field inside dropdown
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                    child: TextField(
                      controller: _searchController,
                      focusNode: _searchFocusNode,
                      autofocus: true,
                      style: AppTextStyles.body1.copyWith(
                        color: isDarkMode ? Colors.white : AppColors.textPrimary,
                      ),
                      decoration: InputDecoration(
                        hintText: 'search_substitute'.tr(),
                        hintStyle: AppTextStyles.body1.copyWith(
                          color: AppColors.grey,
                        ),
                        prefixIcon: Icon(
                          Icons.search_rounded,
                          color: AppColors.blue,
                          size: 20,
                        ),
                        suffixIcon: _searchQuery.isNotEmpty
                            ? IconButton(
                                icon: Icon(
                                  Icons.clear_rounded,
                                  color: AppColors.grey,
                                  size: 20,
                                ),
                                onPressed: () {
                                  _searchController.clear();
                                  setState(() {
                                    _searchQuery = '';
                                  });
                                  setModalState(() {});
                                },
                              )
                            : null,
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: isDarkMode
                                ? Colors.grey.shade700
                                : Colors.grey.shade300,
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: isDarkMode
                                ? Colors.grey.shade700
                                : Colors.grey.shade300,
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: AppColors.blue,
                            width: 2,
                          ),
                        ),
                        filled: true,
                        fillColor: isDarkMode
                            ? theme.cardColor
                            : Colors.white,
                        contentPadding: const EdgeInsets.symmetric(vertical: 16, horizontal: 16),
                      ),
                      onChanged: (value) {
                        setState(() {
                          _searchQuery = value;
                        });
                        setModalState(() {});
                      },
                    ),
                  ),
                  const Divider(height: 1),
                  // List of users
                  Expanded(
                    child: currentFiltered.isEmpty && _searchQuery.isNotEmpty
                        ? Center(
                            child: Padding(
                              padding: const EdgeInsets.all(40),
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    Icons.search_off_rounded,
                                    color: AppColors.grey,
                                    size: 48,
                                  ),
                                  const SizedBox(height: 16),
                                  Text(
                                    'no_results_found'.tr(),
                                    style: AppTextStyles.body1.copyWith(
                                      color: AppColors.grey,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  Text(
                                    'try_different_search_term'.tr(),
                                    style: AppTextStyles.caption.copyWith(
                                      color: AppColors.grey,
                                      fontSize: 12,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : ListView.builder(
                            controller: scrollController,
                            shrinkWrap: true,
                            itemCount: currentFiltered.length,
                            padding: const EdgeInsets.symmetric(vertical: 8),
                            itemBuilder: (context, index) {
                              final user = currentFiltered[index];
                              final isSelected = usersProvider.isUserSelected(user.id ?? 0);
                              return InkWell(
                                onTap: () {
                                  usersProvider.setSelectedSubstitute(user);
                                  _searchController.clear();
                                  setState(() {
                                    _searchQuery = '';
                                  });
                                  Navigator.of(context).pop();
                                },
                                child: _buildUserItem(user, isSelected),
                              );
                            },
                          ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    ).then((_) {
      // Clear search when modal is closed
      _searchController.clear();
      setState(() {
        _searchQuery = '';
      });
    });
  }

  /// Builds professional dropdown
  Widget _buildDropdown(
    List<UserData> allUsers,
    List<UserData> filteredUsers,
    UserData? selectedSubstitute,
    UsersProvider usersProvider,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      spacing: 12,
      children: [
        Row(
          children: [
            Text("substitute".tr(), style: AppTextStyles.heading3),
            const SizedBox(width: 8),
            Text(
              'optional'.tr(),
              style: AppTextStyles.caption.copyWith(
                color: AppColors.grey,
                fontSize: 12,
              ),
            ),
            const Spacer(),
            if (allUsers.isNotEmpty)
              Text(
                "${filteredUsers.length}/${allUsers.length}",
                style: AppTextStyles.caption.copyWith(
                  color: AppColors.blue,
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                ),
              ),
            SizedBox(width: 5),
            Text(
              'n_available'.tr(args: [allUsers.length.toString()]),
              style: AppTextStyles.caption.copyWith(
                color: AppColors.blue,
                fontSize: 11,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
        // Custom Searchable Dropdown
        AppCard(
          radiuss: BorderRadius.circular(8),
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
          child: InkWell(
            onTap: () => _showCustomDropdown(context, allUsers, filteredUsers, selectedSubstitute, usersProvider),
            child: Row(
              children: [
                Icon(
                  Icons.person_add_outlined,
                  color: AppColors.blue,
                  size: 24,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: selectedSubstitute != null
                      ? Row(
                          children: [
                            Builder(
                              builder: (context) {
                                final avatarColor = _getAvatarColor(selectedSubstitute.name ?? '');
                                return CircleAvatar(
                                  radius: 14,
                                  backgroundColor: avatarColor,
                                  backgroundImage:
                                      selectedSubstitute.avatarUrl.isNotEmpty
                                          ? NetworkImage(selectedSubstitute.avatarUrl)
                                          : null,
                                  child:
                                      selectedSubstitute.avatarUrl.isEmpty
                                          ? Text(
                                            _getInitials(selectedSubstitute.name ?? ''),
                                            style: TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w700,
                                              color: _getTextColorForBackground(
                                                avatarColor,
                                              ),
                                            ),
                                          )
                                          : null,
                                );
                              },
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                selectedSubstitute.name ?? 'unknown'.tr(),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: AppTextStyles.body1.copyWith(
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.blue,
                                ),
                              ),
                            ),
                          ],
                        )
                      : Text.rich(
                          TextSpan(
                            children: [
                              TextSpan(
                                text: 'select_a_substitute'.tr(),
                                style: AppTextStyles.body1.copyWith(
                                  color: AppColors.grey,
                                ),
                              ),
                              const TextSpan(text: '  •  '),
                              TextSpan(
                                text: 'optional_field'.tr(),
                                style: AppTextStyles.caption.copyWith(
                                  color: AppColors.grey,
                                  fontSize: 11,
                                ),
                              ),
                            ],
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                ),
                const SizedBox(width: 8),
                Image.asset(AppImages.arrowDown, height: 16),
              ],
            ),
          ),
        ),
      ],
    );
  }

  /// Builds a professional user item with avatar, name, and designation
  Widget _buildUserItem(UserData user, bool isSelected) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
      child: Row(
        children: [
          // Professional User Avatar with Badge
          Stack(
            children: [
              Hero(
                tag: 'user_avatar_${user.id}',
                child: Container(
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: isSelected ? AppColors.blue : Colors.transparent,
                      width: 2,
                    ),
                  ),
                  child: Builder(
                    builder: (context) {
                      final avatarColor = _getAvatarColor(user.name ?? '');
                      return CircleAvatar(
                        radius: 20,
                        backgroundColor: avatarColor,
                        backgroundImage:
                            user.avatarUrl.isNotEmpty
                                ? NetworkImage(user.avatarUrl)
                                : null,
                        child:
                            user.avatarUrl.isEmpty
                                ? Text(
                                  _getInitials(user.name ?? ''),
                                  style: TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w700,
                                    color: _getTextColorForBackground(
                                      avatarColor,
                                    ),
                                  ),
                                )
                                : null,
                      );
                    },
                  ),
                ),
              ),
              // Online status indicator (optional)
              if (isSelected)
                Positioned(
                  right: 0,
                  bottom: 0,
                  child: Container(
                    width: 12,
                    height: 12,
                    decoration: BoxDecoration(
                      color: AppColors.blue,
                      shape: BoxShape.circle,
                      border: Border.all(color: Colors.white, width: 2),
                    ),
                    child: Icon(Icons.check, size: 6, color: Colors.white),
                  ),
                ),
            ],
          ),
          const SizedBox(width: 14),

          // User Information
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Builder(
                        builder: (context) {
                          final theme = Theme.of(context);
                          final isDarkMode =
                              theme.brightness == Brightness.dark;
                          return Text(
                            user.name ?? 'unknown'.tr(),
                            style: AppTextStyles.body1.copyWith(
                              fontWeight:
                                  isSelected
                                      ? FontWeight.w600
                                      : FontWeight.w500,
                              color:
                                  isSelected
                                      ? AppColors.blue
                                      : (isDarkMode
                                          ? Colors.white
                                          : AppColors.textPrimary),
                            ),
                            overflow: TextOverflow.ellipsis,
                            maxLines: 1,
                          );
                        },
                      ),
                    ),
                  ],
                ),
                if (user.designation != null &&
                    user.designation!.isNotEmpty) ...[
                  const SizedBox(height: 3),
                  Builder(
                    builder: (context) {
                      final theme = Theme.of(context);
                      final isDarkMode = theme.brightness == Brightness.dark;
                      return Row(
                        children: [
                          Icon(
                            Icons.work_outline_rounded,
                            size: 11,
                            color:
                                isDarkMode
                                    ? Colors.white.withValues(alpha: 0.7)
                                    : AppColors.grey,
                          ),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(
                              user.designation!,
                              style: AppTextStyles.caption.copyWith(
                                color:
                                    isDarkMode
                                        ? Colors.white.withValues(alpha: 0.7)
                                        : AppColors.grey,
                                fontSize: 11,
                              ),
                              overflow: TextOverflow.ellipsis,
                              maxLines: 1,
                            ),
                          ),
                        ],
                      );
                    },
                  ),
                ],
                if (user.department != null && user.department!.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Builder(
                    builder: (context) {
                      final theme = Theme.of(context);
                      final isDarkMode = theme.brightness == Brightness.dark;
                      return Row(
                        children: [
                          Icon(
                            Icons.business_outlined,
                            size: 10,
                            color:
                                isDarkMode
                                    ? Colors.white.withValues(alpha: 0.5)
                                    : AppColors.grey.withValues(alpha: 0.7),
                          ),
                          const SizedBox(width: 4),
                          Expanded(
                            child: Text(
                              user.department!,
                              style: AppTextStyles.caption.copyWith(
                                color:
                                    isDarkMode
                                        ? Colors.white.withValues(alpha: 0.5)
                                        : AppColors.grey.withValues(alpha: 0.7),
                                fontSize: 10,
                              ),
                              overflow: TextOverflow.ellipsis,
                              maxLines: 1,
                            ),
                          ),
                        ],
                      );
                    },
                  ),
                ],
              ],
            ),
          ),

          // Selected indicator
          if (isSelected) ...[
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: AppColors.blue,
                shape: BoxShape.circle,
              ),
              child: Icon(Icons.check_rounded, size: 14, color: Colors.white),
            ),
          ],
        ],
      ),
    );
  }

  /// Gets initials from name for avatar placeholder
  String _getInitials(String name) {
    if (name.isEmpty) return '?';

    final parts = name.trim().split(' ');
    if (parts.length >= 2) {
      return '${parts[0][0]}${parts[1][0]}'.toUpperCase();
    }
    return name[0].toUpperCase();
  }

  /// Gets a unique color for each user's avatar based on their name
  /// Colors are optimized for white text contrast in both light and dark modes
  Color _getAvatarColor(String name) {
    final theme = Theme.of(context);
    final isDarkMode = theme.brightness == Brightness.dark;

    // Vibrant, saturated colors that ensure white text is always readable
    // These colors have good contrast with white text in both themes
    final colors = [
      AppColors.blue,
      const Color(0xFF6366F1), // Indigo
      const Color(0xFF8B5CF6), // Purple
      const Color(0xFFEC4899), // Pink
      const Color(0xFF10B981), // Green
      const Color(0xFFF59E0B), // Amber
      const Color(0xFFEF4444), // Red
      const Color(0xFF06B6D4), // Cyan
    ];

    // Use first character code to determine color
    final index = name.isNotEmpty ? name.codeUnitAt(0) % colors.length : 0;
    final baseColor = colors[index];

    // In dark mode, brighten the color significantly for better visibility
    // This ensures white text remains clearly visible against the background
    if (isDarkMode) {
      final hsl = HSLColor.fromColor(baseColor);
      // Increase lightness (brighten) - ensure minimum lightness of 0.4 for good contrast
      final minLightness = 0.4;
      final currentLightness = hsl.lightness;
      final targetLightness =
          currentLightness < minLightness
              ? minLightness
              : (currentLightness * 1.3).clamp(minLightness, 0.7);
      final brightened = hsl.withLightness(targetLightness);
      return brightened.toColor();
    }

    return baseColor;
  }

  /// Determines the best text color for avatar initials
  /// Always uses white for colored avatar backgrounds to ensure good contrast
  Color _getTextColorForBackground(Color backgroundColor) {
    // In dark mode, always use white text for better visibility
    // In light mode, also use white as the avatar colors are vibrant enough
    // to provide good contrast with white text
    return Colors.white;
  }
}
