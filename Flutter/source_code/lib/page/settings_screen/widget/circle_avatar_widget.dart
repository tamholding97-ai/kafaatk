import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:on_hrm/core/providers/home/home_provider.dart';
import 'package:on_hrm/data/local/shared_pref.dart';

class CircleAvatarWidget extends StatefulWidget {
  const CircleAvatarWidget({super.key});

  @override
  State<CircleAvatarWidget> createState() => _CircleAvatarWidgetState();
}

class _CircleAvatarWidgetState extends State<CircleAvatarWidget> {
  String? _userName;
  String? _userEmail;

  @override
  void initState() {
    super.initState();
    _loadUserData();
  }

  Future<void> _loadUserData() async {
    final name = await SharedPref.getValue(SharedPref.keyUserName);
    final email = await SharedPref.getValue(SharedPref.keyUserEmail);

    if (mounted) {
      setState(() {
        _userName = name;
        _userEmail = email;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Consumer<HomeProvider>(
      builder: (context, homeProvider, child) {
        final avatarUrl = homeProvider.userAvatarUrl;

        return Column(
          children: [
            CircleAvatar(
              key: ValueKey(avatarUrl), // Force rebuild when URL changes
              radius: 50,
              backgroundColor: Colors.grey.shade200,
              child:
                  avatarUrl != null && avatarUrl.isNotEmpty
                      ? ClipOval(
                        child: CachedNetworkImage(
                          key: ValueKey(
                            avatarUrl,
                          ), // Force CachedNetworkImage to rebuild
                          imageUrl: avatarUrl,
                          width: 100,
                          height: 100,
                          fit: BoxFit.cover,
                          placeholder:
                              (context, url) => Center(
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                ),
                              ),
                          errorWidget:
                              (context, url, error) => Image.asset(
                                'assets/background_image/man.webp',
                                fit: BoxFit.cover,
                              ),
                        ),
                      )
                      : ClipOval(
                        child: Image.asset(
                          'assets/background_image/man.webp',
                          width: 100,
                          height: 100,
                          fit: BoxFit.cover,
                        ),
                      ),
            ),
            SizedBox(height: 16),
            Text(
              _userName ?? 'Loading...',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.w500),
            ),
            SizedBox(height: 8),
            Text(
              _userEmail ?? 'Loading...',
              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w400),
            ),
          ],
        );
      },
    );
  }
}
