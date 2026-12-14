import 'package:flutter/material.dart';

class AppColors {
  /// Kafaat brand palette, sampled from the supplied artwork:
  ///   #0E6E56 primary deep green   #1E9E75 accent mid green
  ///   #5DC9A4 mint                 #E0F4ED pale mint
  ///
  /// [primaryColor], [containerColor] and [blue] were all the vendor's
  /// #5641F3 purple and are all brand-carrying, so all three move together.
  /// The status colours below (approved/reject/pending/checkout/break) and
  /// [secondary] are SEMANTIC, not brand - [secondary] is the warning amber
  /// used by the GPS-spoofing and error handlers - so they are left alone.
  static const Color brandPrimary = Color(0xFF0E6E56);
  static const Color brandAccent = Color(0xFF1E9E75);
  static const Color brandMint = Color(0xFF5DC9A4);
  static const Color brandPaleMint = Color(0xFFE0F4ED);

  static const Color primaryColor = brandPrimary;
  static const Color backgroundColor = brandPaleMint;
  static const Color lightBlack = Color(0xff545C66);
  static const Color lightWhite = Color(0xffD6E2EF);
  static const Color errorColor = Colors.red;
  static const Color secondary = Color(0xFFFF6600);
  static const Color containerColor = brandPrimary;
  static const Color background = Color(0xFFF6F6F6);
  static const Color textPrimary = Color(0xFF333333);
  static const Color textSecondary = Color(0xFF666666);
  static const Color containerBackground = Color.fromRGBO(255, 255, 255, 0.2);
  static const Color formBackground = Color.fromRGBO(255, 255, 255, 0.3);
  static const Color white = Colors.white;
  static const Color black = Colors.black;
  static const Color indicatorBlack = Color(0xFF161F2B);
  static const Color grey = Colors.grey;
  static const Color lightGrey = Color(0xFFE0E0E0);
  static const Color blue = Color(0xFF5641F3);
  static const Color checkOutColor = Color(0xFFCD4040);
  static const Color breakEndColor = Color(0xFFF26522);
  static const Color approvedContainerColor = Color(0xFFEAF8F7);
  static const Color approvedTextColor = Color(0xFF26B274);
  static const Color rejectContainerColor = Color(0xFFF5F1F4);
  static const Color rejectTextColor = Color(0xFFCD4040);

  static const Color pendingContainerColor = Color(0xFFF8EEED);
  static const Color pendingTextColor = Color(0xFFF26423);
}
