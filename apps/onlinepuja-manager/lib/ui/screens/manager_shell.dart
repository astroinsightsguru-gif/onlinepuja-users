import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../providers/call_provider.dart';
import '../../providers/language_provider.dart';
import '../../services/manager_auth_session.dart';
import '../../services/update_service.dart';
import '../../theme/manager_theme.dart';
import 'astrologers/astrologers_hub_screen.dart';
import 'b2b/b2b_partner_hub_screen.dart';
import 'blogs/blogs_management_screen.dart';
import 'blogs/vedic_seo_aeo_screen.dart';
import 'bookings/master_bookings_screen.dart';
import 'campaigns/campaign_automation_screen.dart';
import 'crm/crm_hub_screen.dart';
import 'crm/leads_pipeline_screen.dart';
import 'dashboard/live_radar_screen.dart';
import 'dialer/dialer_screen.dart';
import 'email/email_campaign_hub_screen.dart';
import 'finance/finance_hub_screen.dart';
import 'fulfillment/sankalp_fulfillment_screen.dart';
import 'growth/growth_ai_cockpit_screen.dart';
import 'growth/growth_broadcast_screen.dart';
import 'kundli/kundli_studio_screen.dart';
import 'agents/paperclip_squad_screen.dart';
import 'quotes/quotation_desk_screen.dart';
import 'social/social_management_screen.dart';
import 'social/social_studio_screen.dart';
import 'studio/banner_puja_studio_screen.dart';
import 'team/team_management_screen.dart';
import 'whatsapp/whatsapp_inbox_screen.dart';
import '../widgets/active_call_hud.dart';
import '../widgets/logout_confirm_dialog.dart';
import '../widgets/post_call_action_sheet.dart';

class ManagerShell extends StatefulWidget {
  const ManagerShell({super.key});

  @override
  State<ManagerShell> createState() => _ManagerShellState();
}

class _ManagerShellState extends State<ManagerShell> {
  int _currentIndex = 0;
  bool _isPostCallSheetOpen = false;
  bool _hideBottomBarForChat = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        UpdateService.checkOnStartup(context);
      }
    });
  }

  final List<Map<String, dynamic>> _rawDestinations = [
    {
      'key': 'radar',
      'label': 'Radar',
      'icon': Icons.radar_rounded,
      'color': ManagerTheme.brandGold,
      'module': null,
      'screen': const LiveRadarScreen(),
    },
    {
      'key': 'dialer',
      'label': 'Dialer',
      'icon': Icons.phone_rounded,
      'color': const Color(0xFF25D366),
      'module': 'crm',
      'screen': const DialerScreen(),
    },
    {
      'key': 'whatsapp',
      'label': 'WhatsApp',
      'icon': Icons.chat_bubble_rounded,
      'color': const Color(0xFF25D366),
      'module': 'campaigns',
      'screen': const WhatsAppInboxScreen(),
    },
    {
      'key': 'devotees',
      'label': 'Devotees',
      'icon': Icons.people_alt_rounded,
      'color': ManagerTheme.brandGold,
      'module': 'crm',
      'screen': const CrmHubScreen(),
    },
    {
      'key': 'astrologers',
      'label': 'Astrologers',
      'icon': Icons.self_improvement_rounded,
      'color': const Color(0xFFF59E0B),
      'module': 'astrologers',
      'screen': const AstrologersHubScreen(),
    },
    {
      'key': 'b2b_network',
      'label': 'B2B Network',
      'icon': Icons.business_center_rounded,
      'color': const Color(0xFF38BDF8),
      'module': 'b2b',
      'screen': const B2bPartnerHubScreen(),
    },
    {
      'key': 'quotes',
      'label': 'Quotes',
      'icon': Icons.description_rounded,
      'color': ManagerTheme.brandGold,
      'module': 'finance',
      'screen': const QuotationDeskScreen(),
    },
    {
      'key': 'sankalp',
      'label': 'Sankalp',
      'icon': Icons.local_shipping_rounded,
      'color': const Color(0xFF60A5FA),
      'module': 'crm',
      'screen': const SankalpFulfillmentScreen(),
    },
    {
      'key': 'ai_squad',
      'label': 'AI Squad',
      'icon': Icons.hub_rounded,
      'color': const Color(0xFFA78BFA),
      'module': 'paperclip',
      'screen': const PaperclipSquadScreen(embedded: true),
    },
    {
      'key': 'growth_ai',
      'label': 'Growth AI',
      'icon': Icons.auto_awesome_rounded,
      'color': ManagerTheme.brandGold,
      'module': 'campaigns',
      'screen': const GrowthAiCockpitScreen(),
    },
    {
      'key': 'social_hub',
      'label': 'Social Hub',
      'icon': Icons.share_rounded,
      'color': const Color(0xFFF43F5E),
      'module': 'campaigns',
      'screen': const SocialManagementScreen(),
    },
    {
      'key': 'blogs_hub',
      'label': 'Blogs Hub',
      'icon': Icons.menu_book_rounded,
      'color': const Color(0xFF34D399),
      'module': 'seo',
      'screen': const BlogsManagementScreen(),
    },
    {
      'key': 'finance',
      'label': 'Finance',
      'icon': Icons.account_balance_wallet_rounded,
      'color': const Color(0xFF10B981),
      'module': 'finance',
      'screen': const FinanceHubScreen(),
    },
    {
      'key': 'email_hub',
      'label': 'Brevo Email',
      'icon': Icons.mail_rounded,
      'color': const Color(0xFFFB923C),
      'module': 'campaigns',
      'screen': const EmailCampaignHubScreen(),
    },
    {
      'key': 'kundli',
      'label': 'Kundli PDF',
      'icon': Icons.picture_as_pdf_rounded,
      'color': const Color(0xFFFBBF24),
      'module': 'kundli',
      'screen': const KundliStudioScreen(),
    },
    {
      'key': 'team_access',
      'label': 'Team & Access',
      'icon': Icons.admin_panel_settings_rounded,
      'color': const Color(0xFFEC4899),
      'module': 'team',
      'screen': const TeamManagementScreen(),
    },
  ];



  void _showUserMenu(BuildContext context, ManagerAuthSession session) {
    showModalBottomSheet(
      context: context,
      backgroundColor: const Color(0xFF1E293B),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  CircleAvatar(
                    radius: 24,
                    backgroundColor: ManagerTheme.brandGold.withValues(alpha: 0.2),
                    child: Text(
                      session.name.isNotEmpty ? session.name[0].toUpperCase() : 'A',
                      style: const TextStyle(color: ManagerTheme.brandGold, fontSize: 20, fontWeight: FontWeight.bold),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          session.name,
                          style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold),
                        ),
                        Text(
                          session.email,
                          style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 12),
                        ),
                        const SizedBox(height: 4),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                          decoration: BoxDecoration(
                            color: session.isSuperAdmin
                                ? ManagerTheme.brandGold.withValues(alpha: 0.2)
                                : const Color(0xFF38BDF8).withValues(alpha: 0.2),
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(
                              color: session.isSuperAdmin ? ManagerTheme.brandGold : const Color(0xFF38BDF8),
                            ),
                          ),
                          child: Text(
                            session.role.toUpperCase(),
                            style: TextStyle(
                              color: session.isSuperAdmin ? ManagerTheme.brandGold : const Color(0xFF38BDF8),
                              fontSize: 10,
                              fontWeight: FontWeight.w900,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              const Divider(color: Color(0xFF334155)),
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: () {
                  Navigator.pop(ctx);
                  session.lockApp();
                },
                icon: const Icon(Icons.lock_rounded, size: 18, color: Colors.white70),
                label: const Text('Lock App with PIN', style: TextStyle(color: Colors.white70)),
                style: OutlinedButton.styleFrom(
                  side: const BorderSide(color: Color(0xFF475569)),
                  padding: const EdgeInsets.symmetric(vertical: 12),
                ),
              ),
              const SizedBox(height: 10),
              ElevatedButton.icon(
                onPressed: () async {
                  Navigator.pop(ctx);
                  await confirmAndLogoutManager(context);
                },
                icon: const Icon(Icons.logout_rounded, size: 18),
                label: const Text('Log Out'),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFFEF4444),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 12),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showMasterHubLauncher(BuildContext context, ManagerAuthSession session) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: const Color(0xFF0F172A),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (ctx) => Consumer<LanguageProvider>(
        builder: (_, lang, __) {
          final clusters = [
            {
              'title': lang.bi('Sales & Devotee CRM', 'बिक्री और भक्तजन CRM'),
              'icon': Icons.point_of_sale_rounded,
              'color': ManagerTheme.brandGold,
              'items': [
                {'name': lang.bi('Live Radar', 'लाइव रडार'), 'icon': Icons.radar_rounded, 'color': ManagerTheme.brandGold, 'module': null, 'target': const LiveRadarScreen()},
                {'name': lang.bi('Devotees & Gotra Vault', 'भक्त और गोत्र वॉल्ट'), 'icon': Icons.people_alt_rounded, 'color': const Color(0xFFF59E0B), 'module': 'crm', 'target': const CrmHubScreen()},
                {'name': lang.bi('Devotee Leads Pipeline', 'भक्त लीड पाइपलाइन'), 'icon': Icons.view_kanban_rounded, 'color': const Color(0xFFFBBF24), 'module': 'crm', 'target': const LeadsPipelineScreen()},
                {'name': lang.bi('Smart Dialer', 'स्मार्ट डायलर'), 'icon': Icons.phone_in_talk_rounded, 'color': const Color(0xFF25D366), 'module': 'crm', 'target': const DialerScreen()},
                {'name': lang.bi('Master Bookings & Revenue', 'मास्टर बुकिंग और आय'), 'icon': Icons.account_balance_wallet_rounded, 'color': const Color(0xFF34D399), 'module': 'finance', 'target': const MasterBookingsScreen()},
                {'name': lang.bi('Dynamic Quotations Desk', 'दक्षिणा प्रस्ताव डेस्क'), 'icon': Icons.description_rounded, 'color': const Color(0xFF60A5FA), 'module': 'finance', 'target': const QuotationDeskScreen()},
                {'name': lang.bi('WhatsApp Devotee Inbox', 'व्हाट्सएप भक्त इनबॉक्स'), 'icon': Icons.chat_bubble_rounded, 'color': const Color(0xFF25D366), 'module': 'campaigns', 'target': const WhatsAppInboxScreen()},
              ],
            },
            {
              'title': lang.bi('Sacred Puja Operations', 'पावन पूजा संचालन'),
              'icon': Icons.temple_hindu_rounded,
              'color': const Color(0xFFF59E0B),
              'items': [
                {'name': lang.bi('Sankalp Fulfillment & Video', 'संकल्प पूर्ति और वीडियो'), 'icon': Icons.local_shipping_rounded, 'color': const Color(0xFF60A5FA), 'module': 'crm', 'target': const SankalpFulfillmentScreen()},
                {'name': lang.bi('Astrologers & Pandits Hub', 'ज्योतिषी एवं पंडित हब'), 'icon': Icons.self_improvement_rounded, 'color': const Color(0xFFF59E0B), 'module': 'astrologers', 'target': const AstrologersHubScreen()},
                {'name': lang.bi('Vedic Janampatri PDF Studio', 'वैदिक जन्मपत्री PDF स्टूडियो'), 'icon': Icons.picture_as_pdf_rounded, 'color': const Color(0xFFFBBF24), 'module': 'kundli', 'target': const KundliStudioScreen()},
                {'name': lang.bi('Puja Pricing & Banners Studio', 'पूजा मूल्य और बैनर स्टूडियो'), 'icon': Icons.storefront_rounded, 'color': const Color(0xFFEC4899), 'module': 'crm', 'target': const BannerPujaStudioScreen()},
              ],
            },
            {
              'title': lang.bi('Autonomous Growth AI', 'स्वायत्त ग्रोथ AI'),
              'icon': Icons.auto_awesome_rounded,
              'color': const Color(0xFFA78BFA),
              'items': [
                {'name': lang.bi('Paperclip 8-Agent Squad', 'पेपरक्लिप 8-एजेंट स्क्वाड'), 'icon': Icons.hub_rounded, 'color': const Color(0xFFA78BFA), 'module': 'paperclip', 'target': const PaperclipSquadScreen(embedded: true)},
                {'name': lang.bi('Growth AI Cockpit', 'ग्रोथ AI कॉकपिट'), 'icon': Icons.rocket_launch_rounded, 'color': ManagerTheme.brandGold, 'module': 'campaigns', 'target': const GrowthAiCockpitScreen()},
                {'name': lang.bi('Social Autopilot & Publisher', 'सोशल ऑटोपायलट व पब्लिशर'), 'icon': Icons.share_rounded, 'color': const Color(0xFFF43F5E), 'module': 'campaigns', 'target': const SocialManagementScreen()},
                {'name': lang.bi('Vedic Blogs Studio & Publishing', 'वैदिक ब्लॉग्स स्टूडियो'), 'icon': Icons.menu_book_rounded, 'color': const Color(0xFF34D399), 'module': 'seo', 'target': const BlogsManagementScreen()},
                {'name': lang.bi('B2B Partner & Corporate Radar', 'B2B पार्टनर व कॉर्पोरेट रडार'), 'icon': Icons.business_center_rounded, 'color': const Color(0xFF38BDF8), 'module': 'b2b', 'target': const B2bPartnerHubScreen()},
                {'name': lang.bi('Vedic SEO & AEO Studio', 'वैदिक SEO और AEO स्टूडियो'), 'icon': Icons.manage_search_rounded, 'color': const Color(0xFF34D399), 'module': 'seo', 'target': const VedicSeoAeoScreen()},
                {'name': lang.bi('Social Studio & Reel Creator', 'सोशल और रील क्रिएटर'), 'icon': Icons.video_camera_back_rounded, 'color': const Color(0xFFF43F5E), 'module': 'campaigns', 'target': const SocialStudioScreen()},
                {'name': lang.bi('Brevo Email Campaign Engine', 'ब्रेवो ईमेल अभियान इंजन'), 'icon': Icons.mail_rounded, 'color': const Color(0xFFFB923C), 'module': 'campaigns', 'target': const EmailCampaignHubScreen()},
                {'name': lang.bi('WhatsApp Import & Broadcast', 'व्हाट्सएप संपर्क आयात व प्रसारण'), 'icon': Icons.contact_phone_rounded, 'color': const Color(0xFF25D366), 'module': 'campaigns', 'target': const GrowthBroadcastScreen()},
                {'name': lang.bi('Festival & Muhurat Automations', 'त्योहार व मुहूर्त ऑटोमेशन'), 'icon': Icons.celebration_rounded, 'color': const Color(0xFFE879F9), 'module': 'campaigns', 'target': const CampaignAutomationScreen()},
              ],
            },
            {
              'title': lang.bi('Platform & Team Governance', 'प्लेटफॉर्म व टीम प्रबंधन'),
              'icon': Icons.admin_panel_settings_rounded,
              'color': const Color(0xFFEC4899),
              'items': [
                {'name': lang.bi('Financial Ledger & Margins', 'वित्तीय लेजर और मार्जिन'), 'icon': Icons.account_balance_wallet_rounded, 'color': const Color(0xFF10B981), 'module': 'finance', 'target': const FinanceHubScreen()},
                {'name': lang.bi('Team Members & Role Access', 'टीम सदस्य और भूमिका एक्सेस'), 'icon': Icons.admin_panel_settings_rounded, 'color': const Color(0xFFEC4899), 'module': 'team', 'target': const TeamManagementScreen()},
              ],
            },
          ];

          return DraggableScrollableSheet(
            initialChildSize: 0.85,
            minChildSize: 0.5,
            maxChildSize: 0.95,
            expand: false,
            builder: (_, scrollController) => Column(
              children: [
                Container(
                  margin: const EdgeInsets.only(top: 12, bottom: 8),
                  width: 44,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.white24,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
                  child: Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: ManagerTheme.brandGold.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: const Icon(Icons.dashboard_customize_rounded, color: ManagerTheme.brandGold, size: 20),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              lang.bi('OnlinePuja Command Hubs', 'ऑनलाइनपूजा कमांड हब्स'),
                              style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.bold),
                            ),
                            Text(
                              lang.bi('Unified 4-Cluster Access to all 31 Sacred Operations', 'सभी 31 पावन सेवाओं का एकीकृत केंद्र'),
                              style: const TextStyle(color: Color(0xFF94A3B8), fontSize: 11),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        onPressed: () => Navigator.pop(ctx),
                        icon: const Icon(Icons.close_rounded, color: Colors.white60),
                      ),
                    ],
                  ),
                ),

            // Executive Header Toolbar: Profile + Language Switch + Logout
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                decoration: BoxDecoration(
                  color: const Color(0xFF1E293B).withValues(alpha: 0.6),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFF334155), width: 0.8),
                ),
                child: Row(
                  children: [
                    InkWell(
                      onTap: () {
                        Navigator.pop(ctx);
                        _showUserMenu(context, session);
                      },
                      borderRadius: BorderRadius.circular(20),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          CircleAvatar(
                            radius: 14,
                            backgroundColor: session.isSuperAdmin ? ManagerTheme.brandGold : const Color(0xFF38BDF8),
                            child: Text(
                              session.name.isNotEmpty ? session.name[0].toUpperCase() : 'U',
                              style: const TextStyle(color: Color(0xFF0B0F19), fontSize: 11, fontWeight: FontWeight.bold),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                session.name,
                                style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.bold),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                              Text(
                                session.role.toUpperCase(),
                                style: TextStyle(
                                  color: session.isSuperAdmin ? ManagerTheme.brandGold : const Color(0xFF38BDF8),
                                  fontSize: 9,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                    const Spacer(),
                    Consumer<LanguageProvider>(
                      builder: (_, langProv, __) => InkWell(
                        onTap: () => langProv.toggleLanguage(),
                        borderRadius: BorderRadius.circular(8),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                          decoration: BoxDecoration(
                            color: const Color(0xFF0F172A),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(color: ManagerTheme.brandGold.withValues(alpha: 0.4), width: 0.8),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(Icons.translate_rounded, color: ManagerTheme.brandGold, size: 13),
                              const SizedBox(width: 4),
                              Text(
                                langProv.isHindi ? 'हिन्दी' : 'English',
                                style: const TextStyle(color: ManagerTheme.brandGold, fontSize: 10, fontWeight: FontWeight.bold),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton(
                      icon: const Icon(Icons.system_update_rounded, color: Color(0xFF38BDF8), size: 18),
                      tooltip: lang.bi('Check for Updates', 'अपडेट जांचें'),
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(),
                      onPressed: () async {
                        final messenger = ScaffoldMessenger.of(context);
                        final info = await UpdateService.checkForUpdate();
                        if (!mounted) return;
                        if (info != null && info.hasUpdate) {
                          Navigator.pop(ctx);
                          UpdateService.showUpdateDialog(context, info);
                        } else {
                          messenger.showSnackBar(
                            SnackBar(
                              content: Text(
                                lang.bi(
                                  '✓ You are on the latest v${UpdateService.currentVersion}+${UpdateService.currentBuildNumber}',
                                  '✓ आप नवीनतम वर्ज़न v${UpdateService.currentVersion}+${UpdateService.currentBuildNumber} पर हैं',
                                ),
                              ),
                              duration: const Duration(seconds: 2),
                            ),
                          );
                        }
                      },
                    ),
                    const SizedBox(width: 10),
                    IconButton(
                      icon: const Icon(Icons.logout_rounded, color: Color(0xFFEF4444), size: 18),
                      tooltip: 'Log Out',
                      padding: EdgeInsets.zero,
                      constraints: const BoxConstraints(),
                      onPressed: () async {
                        Navigator.pop(ctx);
                        await confirmAndLogoutManager(context);
                      },
                    ),
                  ],
                ),
              ),
            ),
            const Divider(color: Color(0xFF1E293B), height: 1),
            Expanded(
              child: ListView.builder(
                controller: scrollController,
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                itemCount: clusters.length,
                itemBuilder: (context, idx) {
                  final cluster = clusters[idx];
                  final items = (cluster['items'] as List).where((item) {
                    final mod = item['module'] as String?;
                    if (mod == null) return true;
                    return session.hasPermission(mod);
                  }).toList();

                  if (items.isEmpty) return const SizedBox.shrink();

                  return Container(
                    margin: const EdgeInsets.only(bottom: 16),
                    decoration: BoxDecoration(
                      color: const Color(0xFF1E293B).withValues(alpha: 0.7),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: (cluster['color'] as Color).withValues(alpha: 0.3)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Padding(
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 10),
                          child: Row(
                            children: [
                              Icon(cluster['icon'] as IconData, color: cluster['color'] as Color, size: 18),
                              const SizedBox(width: 8),
                              Text(
                                cluster['title'] as String,
                                style: TextStyle(
                                  color: cluster['color'] as Color,
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  letterSpacing: 0.4,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const Divider(color: Color(0xFF334155), height: 1),
                        GridView.builder(
                          shrinkWrap: true,
                          physics: const NeverScrollableScrollPhysics(),
                          padding: const EdgeInsets.all(10),
                          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                            crossAxisCount: 2,
                            childAspectRatio: 2.3,
                            crossAxisSpacing: 8,
                            mainAxisSpacing: 8,
                          ),
                          itemCount: items.length,
                          itemBuilder: (context, itemIdx) {
                            final it = items[itemIdx];
                            return Material(
                              color: const Color(0xFF0F172A),
                              borderRadius: BorderRadius.circular(10),
                              child: InkWell(
                                onTap: () {
                                  Navigator.pop(ctx);
                                  Navigator.push(
                                    context,
                                    MaterialPageRoute(builder: (_) => it['target'] as Widget),
                                  );
                                },
                                borderRadius: BorderRadius.circular(10),
                                child: Padding(
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                                  child: Row(
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.all(6),
                                        decoration: BoxDecoration(
                                          color: (it['color'] as Color).withValues(alpha: 0.15),
                                          borderRadius: BorderRadius.circular(8),
                                        ),
                                        child: Icon(it['icon'] as IconData, color: it['color'] as Color, size: 16),
                                      ),
                                      const SizedBox(width: 8),
                                      Expanded(
                                        child: Text(
                                          it['name'] as String,
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w600,
                                          ),
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                      ],
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      );
      },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final callProvider = Provider.of<CallProvider>(context);
    final lang = Provider.of<LanguageProvider>(context);
    final session = Provider.of<ManagerAuthSession>(context);

    // Permission-filtered destinations and screens
    final allowedDestinations = _rawDestinations.where((d) {
      final mod = d['module'] as String?;
      if (mod == null) return true;
      return session.hasPermission(mod);
    }).toList();

    if (_currentIndex >= allowedDestinations.length) {
      _currentIndex = 0;
    }

    final screens = allowedDestinations.map((d) {
      if (d['key'] == 'whatsapp') {
        return WhatsAppInboxScreen(
          onChatFocusChanged: (focused) {
            if (_hideBottomBarForChat != focused && mounted) {
              setState(() => _hideBottomBarForChat = focused);
            }
          },
        );
      }
      return d['screen'] as Widget;
    }).toList();

    // Auto-trigger post call action sheet when call completes
    if (callProvider.lastCompletedCall != null && !_isPostCallSheetOpen) {
      final completedCall = callProvider.lastCompletedCall!;
      _isPostCallSheetOpen = true;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        PostCallActionSheet.show(context, completedCall);
        _isPostCallSheetOpen = false;
      });
    }

    return Scaffold(
      body: Stack(
        children: [
          IndexedStack(
            index: _currentIndex,
            children: screens,
          ),

          // Global Active In-Call Floating HUD
          if (callProvider.callState != CallState.idle)
            const Positioned(
              top: 0,
              left: 0,
              right: 0,
              child: SafeArea(
                child: Padding(
                  padding: EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                  child: ActiveCallHud(),
                ),
              ),
            ),
        ],
      ),

      // World-Class 5-Tab Bottom Navigation Dock (hidden when in focused WhatsApp mobile chat)
      bottomNavigationBar: (_hideBottomBarForChat && _currentIndex == 2)
          ? null
          : Container(
        decoration: BoxDecoration(
          color: const Color(0xFF0F172A),
          border: const Border(
            top: BorderSide(color: Color(0xFF1E293B), width: 1),
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.35),
              blurRadius: 10,
              offset: const Offset(0, -2),
            ),
          ],
        ),
        child: SafeArea(
          top: false,
          child: Container(
            height: 60,
            padding: const EdgeInsets.symmetric(horizontal: 6),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceAround,
              children: [
                _buildTabItem(
                  index: 0,
                  icon: Icons.radar_rounded,
                  label: lang.isHindi ? 'रडार' : 'Radar',
                  activeColor: ManagerTheme.brandGold,
                ),
                _buildTabItem(
                  index: 1,
                  icon: Icons.phone_in_talk_rounded,
                  label: lang.isHindi ? 'डायलर' : 'Dialer',
                  activeColor: const Color(0xFF25D366),
                  badgeCount: callProvider.pendingQueue.length,
                ),
                _buildTabItem(
                  index: 2,
                  icon: Icons.chat_bubble_rounded,
                  label: lang.isHindi ? 'व्हाट्सएप' : 'WhatsApp',
                  activeColor: const Color(0xFF25D366),
                ),
                _buildTabItem(
                  index: 3,
                  icon: Icons.people_alt_rounded,
                  label: lang.isHindi ? 'भक्तजन' : 'Devotees',
                  activeColor: ManagerTheme.brandGold,
                ),
                _buildTabItem(
                  index: 4,
                  icon: Icons.grid_view_rounded,
                  label: lang.isHindi ? '31 हब्स' : '31 Hubs',
                  activeColor: const Color(0xFFA78BFA),
                  isLauncher: true,
                  onTap: () => _showMasterHubLauncher(context, session),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildTabItem({
    required int index,
    required IconData icon,
    required String label,
    required Color activeColor,
    int badgeCount = 0,
    bool isLauncher = false,
    VoidCallback? onTap,
  }) {
    final isSelected = !isLauncher && _currentIndex == index;
    return Expanded(
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap ?? () => setState(() => _currentIndex = index),
          borderRadius: BorderRadius.circular(12),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Stack(
                  clipBehavior: Clip.none,
                  children: [
                    Icon(
                      icon,
                      color: isSelected
                          ? activeColor
                          : (isLauncher ? const Color(0xFFA78BFA).withValues(alpha: 0.8) : Colors.white54),
                      size: isSelected ? 23 : 21,
                    ),
                    if (badgeCount > 0)
                      Positioned(
                        right: -8,
                        top: -5,
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEF4444),
                            borderRadius: BorderRadius.circular(8),
                            boxShadow: [
                              BoxShadow(
                                color: const Color(0xFFEF4444).withValues(alpha: 0.4),
                                blurRadius: 4,
                              ),
                            ],
                          ),
                          constraints: const BoxConstraints(minWidth: 14, minHeight: 14),
                          child: Text(
                            badgeCount > 99 ? '99+' : '$badgeCount',
                            style: const TextStyle(color: Colors.white, fontSize: 8.5, fontWeight: FontWeight.bold),
                            textAlign: TextAlign.center,
                          ),
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 3),
                Text(
                  label,
                  style: TextStyle(
                    color: isSelected ? activeColor : (isLauncher ? const Color(0xFFA78BFA).withValues(alpha: 0.8) : Colors.white54),
                    fontSize: 10,
                    fontWeight: isSelected ? FontWeight.w700 : FontWeight.w500,
                    letterSpacing: 0.2,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
