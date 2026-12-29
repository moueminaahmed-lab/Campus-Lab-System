
import 'dart:async';
import 'dart:js_interop';
import 'dart:js_interop_unsafe';

import 'package:flutter/material.dart';
import 'services/api_service.dart';
import 'screens/feature_page.dart';

@JS('window.isCampusRecaptchaReady')
external bool isCampusRecaptchaReady();

@JS('window.renderCampusRecaptcha')
external JSAny? renderCampusRecaptcha(
  JSString elementId,
  JSFunction callback,
);

void main() {
  runApp(const CampusLabApp());
}

class CampusLabApp extends StatelessWidget {
  const CampusLabApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      title: 'Campus Lab',
      theme: ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: const Color(0xFF176B67),
        ),
        scaffoldBackgroundColor: const Color(0xFFF5F7F8),
      ),
      home: const LoginScreen(),
    );
  }
}

// LOGIN SCREEN

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final emailController = TextEditingController();
  final passwordController = TextEditingController();

  bool isLoading = false;
  String captchaToken = '';

  @override
  void dispose() {
    emailController.dispose();
    passwordController.dispose();
    super.dispose();
  }

  
Future<void> loginUser() async {
  if (emailController.text.trim().isEmpty ||
      passwordController.text.isEmpty) {
    showMessage('Please enter email and password');
    return;
  }

  if (captchaToken.isEmpty) {
    showMessage('Please complete the CAPTCHA verification');
    return;
  }

  setState(() => isLoading = true);

  try {
    final result = await ApiService.login(
      email: emailController.text.trim(),
      password: passwordController.text,
      captchaToken: captchaToken,
    );

    if (!mounted) return;

    if (result['success'] == true) {
      final user = result['user'] as Map<String, dynamic>;
      final role = user['role']?.toString();
      final name = user['full_name']?.toString() ?? 'User';

      Widget dashboard;

      switch (role) {
        case 'borrower':
          dashboard = BorrowerDashboard(name: name);
          break;
        case 'attendant':
          dashboard = AttendantDashboard(name: name);
          break;
        case 'admin':
          dashboard = AdminDashboard(name: name);
          break;
        default:
          showMessage('Unknown user role');
          return;
      }

      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => dashboard),
      );
    } else {
      showMessage(result['error'] ?? 'Login failed');
    }
  } catch (e) {
    if (!mounted) return;
    showMessage('Could not connect to the server');
  } finally {
    if (mounted) {
      setState(() => isLoading = false);
    }
  }
}


  void showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Column(
              children: [
                const Icon(
                  Icons.science_outlined,
                  size: 75,
                  color: Color(0xFF176B67),
                ),
                const SizedBox(height: 15),
                const Text(
                  'Campus Lab',
                  style: TextStyle(
                    fontSize: 30,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF173B3A),
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Equipment & Maker-Space Loan System',
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 35),
                TextField(
                  controller: emailController,
                  keyboardType: TextInputType.emailAddress,
                  decoration: const InputDecoration(
                    labelText: 'Email',
                    prefixIcon: Icon(Icons.email_outlined),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 18),
                TextField(
                  controller: passwordController,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Password',
                    prefixIcon: Icon(Icons.lock_outline),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 22),
                RecaptchaWidget(
                  onTokenChanged: (token) {
                    setState(() => captchaToken = token);
                  },
                ),
                const SizedBox(height: 20),
                SizedBox(
                  width: double.infinity,
                  height: 52,
                  child: ElevatedButton(
                    onPressed: isLoading ? null : loginUser,
                    child: Text(
                      isLoading ? 'Please wait...' : 'Login',
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                TextButton(
                  onPressed: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => const RegisterScreen(),
                      ),
                    );
                  },
                  child: const Text(
                    "Don't have an account? Register",
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class BorrowerDashboard extends StatelessWidget {
  final String name;

  const BorrowerDashboard({super.key, required this.name});

  @override
  Widget build(BuildContext context) {
    return DashboardPage(
      title: 'Borrower Dashboard',
      role: 'borrower',
      name: name,
      icon: Icons.school,
      items: const [
        'Search Equipment',
        'My Loans',
        'Upcoming Loans',
        'Notifications',
      ],
    );
  }
}

class AttendantDashboard extends StatelessWidget {
  final String name;

  const AttendantDashboard({super.key, required this.name});

  @override
  Widget build(BuildContext context) {
    return DashboardPage(
      title: 'Attendant Dashboard',
      role: 'attendant',
      name: name,
      icon: Icons.science,
      items: const [
        'Manage Equipment',
        'Availability Windows',
        'Manage Loans',
        'Notifications',
      ],
    );
  }
}

class AdminDashboard extends StatelessWidget {
  final String name;

  const AdminDashboard({super.key, required this.name});

  @override
  Widget build(BuildContext context) {
    return DashboardPage(
      title: 'Admin Dashboard',
      role: 'admin',
      name: name,
      icon: Icons.admin_panel_settings,
      items: const [
        'Users Directory',
        'Equipment Directory',
        'Loan History',
        'Statistics',
      ],
    );
  }
}

class DashboardPage extends StatelessWidget {
  final String title;
  final String role;
  final String name;
  final IconData icon;
  final List<String> items;

  const DashboardPage({
    super.key,
    required this.title,
    required this.role,
    required this.name,
    required this.icon,
    required this.items,
  });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(title),
        backgroundColor: const Color(0xFF176B67),
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: () {
              ApiService.logout();
              Navigator.pushAndRemoveUntil(
                context,
                MaterialPageRoute(
                  builder: (_) => const LoginScreen(),
                ),
                (route) => false,
              );
            },
          ),
        ],
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 700),
          child: ListView(
            padding: const EdgeInsets.all(24),
            children: [
              Icon(icon, size: 65, color: const Color(0xFF176B67)),
              const SizedBox(height: 16),
              Text(
                'Welcome, $name',
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 25,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 30),
              ...items.map(
                (item) => Card(
                  child: ListTile(
                    leading: const Icon(
                      Icons.arrow_forward_ios,
                      color: Color(0xFF176B67),
                    ),
                    title: Text(item),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () {
                      Navigator.push(context, MaterialPageRoute(
                        builder: (_) => FeaturePage(title: item, role: role),
                      ));
                    },
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}


// REGISTER SCREEN

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final fullNameController = TextEditingController();
  final emailController = TextEditingController();
  final passwordController = TextEditingController();
  final confirmPasswordController = TextEditingController();

  bool isLoading = false;
  String captchaToken = '';

  @override
  void dispose() {
    fullNameController.dispose();
    emailController.dispose();
    passwordController.dispose();
    confirmPasswordController.dispose();
    super.dispose();
  }

  Future<void> registerUser() async {
    final email = emailController.text.trim();

    if (fullNameController.text.trim().isEmpty ||
        email.isEmpty ||
        passwordController.text.isEmpty ||
        confirmPasswordController.text.isEmpty) {
      showMessage('Please fill in all fields');
      return;
    }

    if (passwordController.text.length < 8) {
      showMessage('Password must be at least 8 characters');
      return;
    }

    if (passwordController.text != confirmPasswordController.text) {
      showMessage('Passwords do not match');
      return;
    }

    if (captchaToken.isEmpty) {
      showMessage('Please complete the CAPTCHA verification');
      return;
    }

    setState(() => isLoading = true);

    try {
      final result = await ApiService.register(
        fullName: fullNameController.text.trim(),
        email: email,
        password: passwordController.text,
        role: 'borrower',
        captchaToken: captchaToken,
      );

      

      if (!mounted) return;

      if (result['success'] == true) {
        final devCode = result['dev_code']?.toString();

        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (_) => EmailVerificationScreen(
              email: email,
              initialDevCode: devCode,
            ),
          ),
        );
      } else {
        showMessage(result['error'] ?? 'Registration failed');
      }
    } catch (e) {
      if (!mounted) return;
      showMessage('Could not connect to the server');
    } finally {
      if (mounted) {
        setState(() => isLoading = false);
      }
    }
  }

  void showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Create Account'),
        backgroundColor: const Color(0xFFF5F7F8),
      ),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Icon(
                  Icons.person_add_alt_1,
                  size: 65,
                  color: Color(0xFF176B67),
                ),
                const SizedBox(height: 15),
                const Text(
                  'Join Campus Lab',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 26,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 30),
                TextField(
                  controller: fullNameController,
                  decoration: const InputDecoration(
                    labelText: 'Full Name',
                    prefixIcon: Icon(Icons.person_outline),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 18),
                TextField(
                  controller: emailController,
                  keyboardType: TextInputType.emailAddress,
                  decoration: const InputDecoration(
                    labelText: 'Email',
                    prefixIcon: Icon(Icons.email_outlined),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 18),
                TextField(
                  controller: passwordController,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Password',
                    prefixIcon: Icon(Icons.lock_outline),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 18),
                TextField(
                  controller: confirmPasswordController,
                  obscureText: true,
                  decoration: const InputDecoration(
                    labelText: 'Confirm Password',
                    prefixIcon: Icon(Icons.lock_reset),
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 22),
                RecaptchaWidget(
                  onTokenChanged: (token) {
                    setState(() => captchaToken = token);
                  },
                ),
                const SizedBox(height: 25),
                SizedBox(
                  height: 52,
                  child: ElevatedButton(
                    onPressed: isLoading ? null : registerUser,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF176B67),
                      foregroundColor: Colors.white,
                    ),
                    child: Text(
                      isLoading ? 'Please wait...' : 'Create Account',
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

// EMAIL VERIFICATION SCREEN

class EmailVerificationScreen extends StatefulWidget {
  final String email;
  final String? initialDevCode;

  const EmailVerificationScreen({
    super.key,
    required this.email,
    this.initialDevCode,
  });

  @override
  State<EmailVerificationScreen> createState() =>
      _EmailVerificationScreenState();
}

class _EmailVerificationScreenState
    extends State<EmailVerificationScreen> {
  final codeController = TextEditingController();

  bool isLoading = false;
  String? devCode;

  @override
  void initState() {
    super.initState();
    devCode = widget.initialDevCode;
  }

  @override
  void dispose() {
    codeController.dispose();
    super.dispose();
  }

  void showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }

  Future<void> verifyCode() async {
    final code = codeController.text.trim();

    if (code.length != 6) {
      showMessage('Please enter the 6-digit verification code');
      return;
    }

    setState(() => isLoading = true);

    try {
      final result = await ApiService.verifyEmail(
        email: widget.email,
        code: code,
      );

      if (!mounted) return;

      if (result['success'] == true) {
        showMessage('Email verified successfully!');

        await Future.delayed(const Duration(milliseconds: 800));

        if (!mounted) return;

        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(
            builder: (_) => const LoginScreen(),
          ),
          (route) => false,
        );
      } else {
        showMessage(
          result['error'] ?? 'Invalid or expired verification code',
        );
      }
    } catch (e) {
      if (!mounted) return;
      showMessage('Could not connect to the server');
    } finally {
      if (mounted) {
        setState(() => isLoading = false);
      }
    }
  }

  Future<void> resendCode() async {
    setState(() => isLoading = true);

    try {
      final result = await ApiService.resendCode(
        email: widget.email,
      );

      if (!mounted) return;

      if (result['success'] == true) {
        setState(() {
          devCode = result['dev_code']?.toString();
          codeController.clear();
        });

        showMessage(
          'A new verification code has been requested',
        );
      } else {
        showMessage(
          result['error'] ?? 'Could not resend verification code',
        );
      }
    } catch (e) {
      if (!mounted) return;
      showMessage('Could not connect to the server');
    } finally {
      if (mounted) {
        setState(() => isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Email Verification'),
        backgroundColor: const Color(0xFFF5F7F8),
      ),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(24),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 420),
            child: Column(
              children: [
                const Icon(
                  Icons.mark_email_read_outlined,
                  size: 75,
                  color: Color(0xFF176B67),
                ),
                const SizedBox(height: 20),
                const Text(
                  'Verify Your Email',
                  style: TextStyle(
                    fontSize: 27,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 15),
                const Text(
                  'Enter the 6-digit verification code sent to:',
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 8),
                Text(
                  widget.email,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF176B67),
                  ),
                ),
                const SizedBox(height: 30),
                TextField(
                  controller: codeController,
                  keyboardType: TextInputType.number,
                  maxLength: 6,
                  textAlign: TextAlign.center,
                  decoration: const InputDecoration(
                    labelText: 'Verification Code',
                    hintText: '123456',
                    border: OutlineInputBorder(),
                    counterText: '',
                  ),
                ),
                if (devCode != null && devCode!.isNotEmpty) ...[
                  const SizedBox(height: 15),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(
                      color: const Color(0xFFE5F2EF),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Column(
                      children: [
                        const Text(
                          'Development Verification Code',
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 8),
                        SelectableText(
                          devCode!,
                          style: const TextStyle(
                            fontSize: 25,
                            letterSpacing: 5,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF176B67),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 25),
                SizedBox(
                  width: double.infinity,
                  height: 52,
                  child: ElevatedButton(
                    onPressed: isLoading ? null : verifyCode,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF176B67),
                      foregroundColor: Colors.white,
                    ),
                    child: Text(
                      isLoading ? 'Please wait...' : 'Verify Email',
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                TextButton(
                  onPressed: isLoading ? null : resendCode,
                  child: const Text('Resend Code'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

// RECAPTCHA WIDGET

class RecaptchaWidget extends StatefulWidget {
  final ValueChanged<String> onTokenChanged;

  const RecaptchaWidget({
    super.key,
    required this.onTokenChanged,
  });

  @override
  State<RecaptchaWidget> createState() => _RecaptchaWidgetState();
}

class _RecaptchaWidgetState extends State<RecaptchaWidget> {
  static int nextId = 0;

  late final String elementId;
  Timer? timer;

  bool rendered = false;
  int attempts = 0;

  @override
  void initState() {
    super.initState();
    elementId = 'campus-recaptcha-${nextId++}';
  }

  void onElementCreated(Object element) {
    final jsElement = element as JSObject;
    jsElement.setProperty('id'.toJS, elementId.toJS);
    startWaitingForRecaptcha();
  }

  void startWaitingForRecaptcha() {
    timer?.cancel();

    timer = Timer.periodic(
      const Duration(milliseconds: 300),
      (timer) {
        if (!mounted || rendered) {
          timer.cancel();
          return;
        }

        attempts++;

        try {
          if (isCampusRecaptchaReady()) {
            final callback = ((JSString token) {
              if (!mounted) return;
              widget.onTokenChanged(token.toDart);
            }).toJS;

            final result = renderCampusRecaptcha(
              elementId.toJS,
              callback,
            );

            if (result != null) {
              rendered = true;
              timer.cancel();
            }
          }
        } catch (e) {
          // Wait while the CAPTCHA script loads.
        }

        if (attempts >= 100) {
          timer.cancel();
          if (mounted) setState(() {});
        }
      },
    );
  }

  @override
  void dispose() {
    timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          height: 80,
          child: HtmlElementView.fromTagName(
            tagName: 'div',
            onElementCreated: onElementCreated,
          ),
        ),
        if (!rendered && attempts >= 100)
          const Text(
            'CAPTCHA could not load. Please refresh the page.',
            style: TextStyle(color: Colors.red),
          ),
      ],
    );
  }
}
