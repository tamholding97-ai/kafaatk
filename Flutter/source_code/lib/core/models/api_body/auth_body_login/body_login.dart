class BodyLogin {
  final String? email;
  final String? password;
  final bool rememberMe;

  BodyLogin({this.email, this.password, this.rememberMe = false});

  Map<String, dynamic> toJson() => {
    "email": email,
    "password": password,
    "remember_me": rememberMe,
  };
}
