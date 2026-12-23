import 'dart:convert';
import 'manager_http_client.dart' as http;

class ManagerApiService {
  static const String defaultBaseUrl = 'https://onlinepuja.live/api/manager';

  final String baseUrl;

  ManagerApiService({this.baseUrl = defaultBaseUrl});

  Future<Map<String, dynamic>?> fetchContentStudio() async {
    try {
      final res = await http.get(Uri.parse('$baseUrl/social/content-studio'),
          headers: {'Accept': 'application/json'}).timeout(const Duration(seconds: 20));
      final body = jsonDecode(res.body);
      if (body is Map) return Map<String, dynamic>.from(body);
    } catch (e) { return {'success': false, 'error': e.toString()}; }
    return null;
  }

  Future<Map<String, dynamic>?> createContentStudioDraft(Map<String, dynamic> brief) async {
    try {
      final res = await http.post(Uri.parse('$baseUrl/social/content-studio'),
          headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
          body: jsonEncode({
            'title': brief['title'], 'caption': brief['caption'],
            'source_note': brief['source_note'], 'scenes': brief['scenes'],
          })).timeout(const Duration(seconds: 20));
      final body = jsonDecode(res.body);
      if (body is Map) return Map<String, dynamic>.from(body);
    } catch (e) { return {'success': false, 'error': e.toString()}; }
    return null;
  }

  Future<Map<String, dynamic>?> fetchGoogleSuiteStatus() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/google-suite/status'))
          .timeout(const Duration(seconds: 12));
      final data = jsonDecode(res.body);
      if (res.statusCode == 200 && data is Map && data['success'] == true) {
        return Map<String, dynamic>.from(data);
      }
      if (data is Map) return Map<String, dynamic>.from(data);
    } catch (_) {}
    return null;
  }

  Future<Map<String, dynamic>> startGoogleSuiteConnect(String provider) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/google-suite/connect/$provider'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 12));
      final data = jsonDecode(res.body);
      if (data is Map) return Map<String, dynamic>.from(data);
    } catch (e) {
      return {'success': false, 'message': e.toString()};
    }
    return {
      'success': false,
      'message': 'Could not start Google authorization.'
    };
  }

  Future<Map<String, dynamic>?> fetchGoogleAdsCampaigns(
      {String period = 'LAST_30_DAYS'}) async {
    try {
      final uri = Uri.parse('$baseUrl/google-suite/google-ads/campaigns')
          .replace(queryParameters: {'period': period});
      final res = await http.get(uri).timeout(const Duration(seconds: 35));
      final data = jsonDecode(res.body);
      if (data is Map) return Map<String, dynamic>.from(data);
    } catch (e) {
      return {'success': false, 'message': e.toString()};
    }
    return null;
  }

  Future<Map<String, dynamic>> requestGoogleAdsReview(
      {String period = 'LAST_30_DAYS'}) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/google-suite/google-ads/review'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'period': period}),
          )
          .timeout(const Duration(seconds: 50));
      final data = jsonDecode(res.body);
      if (data is Map) return Map<String, dynamic>.from(data);
    } catch (e) {
      return {'success': false, 'message': e.toString()};
    }
    return {'success': false, 'message': 'AI review could not be generated.'};
  }

  Future<Map<String, dynamic>?> fetchGoogleAnalyticsReport(
      {int days = 30}) async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/google-suite/ga4/report?days=$days'))
          .timeout(const Duration(seconds: 35));
      final data = jsonDecode(res.body);
      if (data is Map) return Map<String, dynamic>.from(data);
    } catch (_) {}
    return null;
  }

  Future<Map<String, dynamic>?> fetchSearchConsoleReport(
      {int days = 28}) async {
    try {
      final res = await http
          .get(Uri.parse(
              '$baseUrl/google-suite/search-console/report?days=$days'))
          .timeout(const Duration(seconds: 35));
      final data = jsonDecode(res.body);
      if (data is Map) return Map<String, dynamic>.from(data);
    } catch (_) {}
    return null;
  }

  Future<void> disconnectGoogleSuite(String provider) async {
    await http
        .delete(Uri.parse('$baseUrl/google-suite/connect/$provider'))
        .timeout(const Duration(seconds: 12));
  }

  // 1. Fetch Live Radar Data
  Future<Map<String, dynamic>?> fetchLiveRadar() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/radar'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true && decoded['data'] != null) {
          return Map<String, dynamic>.from(decoded['data']);
        }
      }
    } catch (_) {
      // Graceful fallback to cached/offline state
    }
    return null;
  }

  // 1b. Fetch Real-time Live Devotee Visitors
  Future<List<Map<String, dynamic>>> fetchLiveRadarVisitors() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/radar/visitors'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true && decoded['visitors'] is List) {
          return List<Map<String, dynamic>>.from(decoded['visitors']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 1c. Fetch Vedic SEO & AEO Overview
  Future<Map<String, dynamic>?> fetchVedicSeoOverview() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/seo/overview'))
          .timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 1d. Auto-Fix AEO Quotability on Article
  Future<Map<String, dynamic>?> fixAeoArticle(int id) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/seo/aeo-fix'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'id': id}),
          )
          .timeout(const Duration(seconds: 25));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 1e. Generate New Vedic Article Draft
  Future<Map<String, dynamic>?> generateVedicDraft(String topic) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/seo/generate-draft'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'topic': topic}),
          )
          .timeout(const Duration(seconds: 35));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 1f. Generate & Schedule 9:16 Devotional Video Reel
  Future<Map<String, dynamic>?> generateSocialReel({
    required String topic,
    required String hook,
    required String script,
    String platform = 'youtube_shorts',
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/social/generate-reel'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'topic': topic,
              'hook': hook,
              'script': script,
              'platform': platform,
            }),
          )
          .timeout(const Duration(seconds: 20));

      final body = jsonDecode(res.body);
      if (body is Map<String, dynamic>) return body;
    } catch (_) {}
    return null;
  }

  // 1g. Generate AI Devotional Poster via FLUX.1
  Future<Map<String, dynamic>?> generateSocialPoster({
    required String prompt,
    required String headline,
    String ratio = '4:5',
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/social/generate-poster'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'prompt': prompt,
              'headline': headline,
              'ratio': ratio,
            }),
          )
          .timeout(const Duration(seconds: 20));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 2. Fetch Banners
  Future<List<Map<String, dynamic>>> fetchBanners() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/banners'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['banners'] is List) {
          return List<Map<String, dynamic>>.from(decoded['banners']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 3. Save / Update Banner
  Future<bool> saveBanner({
    required String bannerImage,
    required String fromDate,
    required String toDate,
    int bannerTypeId = 1,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/banners'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'bannerImage': bannerImage,
              'fromDate': fromDate,
              'toDate': toDate,
              'bannerTypeId': bannerTypeId,
            }),
          )
          .timeout(const Duration(seconds: 10));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 4. Fulfill Sankalp Video & Prasad Courier
  Future<bool> fulfillSankalp({
    required int orderId,
    required String videoUrl,
    required String awbCode,
    String courierPartner = 'India Post Speed Post',
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/sankalp/fulfill'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'order_id': orderId,
              'video_url': videoUrl,
              'awb_code': awbCode,
              'courier_partner': courierPartner,
            }),
          )
          .timeout(const Duration(seconds: 10));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 5. Trigger AI / Growth Brain Action
  Future<String> triggerGrowthAction(String action) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/growth/run-action'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({'action': action}),
          )
          .timeout(const Duration(seconds: 25));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map && decoded['success'] == true) {
          final output = decoded['output']?.toString().trim();
          return output == null || output.isEmpty
              ? 'The command returned success without output. Verify the result.'
              : output;
        }
        return 'Action failed: ${decoded is Map ? decoded['message'] ?? 'The server did not confirm success.' : 'Invalid server response.'}';
      }
      return 'Action failed: server returned HTTP ${res.statusCode}.';
    } catch (e) {
      return 'Action failed: $e';
    }
  }

  // 6. Broadcast Push Notification
  Future<bool> broadcastPush({
    required String title,
    required String body,
    String target = 'all',
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/growth/broadcast'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'title': title,
              'body': body,
              'target': target,
            }),
          )
          .timeout(const Duration(seconds: 10));
      if (res.statusCode != 202) return false;
      final decoded = jsonDecode(res.body);
      return decoded is Map &&
          decoded['success'] == true &&
          decoded['accepted'] == true;
    } catch (_) {
      return false;
    }
  }

  // 7. Fetch AI Agents Fleet
  Future<List<Map<String, dynamic>>> fetchAgents() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/agents'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true && decoded['data'] is List) {
          return List<Map<String, dynamic>>.from(decoded['data']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 8. Toggle Agent Active / Paused
  Future<bool> toggleAgent(int id) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/agents/$id/toggle'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 9. Update Agent Configuration
  Future<bool> updateAgentConfig(int id, Map<String, dynamic> data) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/agents/$id/update'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode(data),
          )
          .timeout(const Duration(seconds: 10));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 10. Run Agent Immediately
  Future<Map<String, dynamic>> runAgentNow(int id) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/agents/$id/run-now'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(const Duration(seconds: 30));
      if (res.statusCode == 200 || res.statusCode == 400) {
        return jsonDecode(res.body) as Map<String, dynamic>;
      }
    } catch (e) {
      return {'success': false, 'message': 'Network error: $e'};
    }
    return {'success': false, 'message': 'Failed to execute agent.'};
  }

  // 11. Fetch Agent Outputs
  Future<List<Map<String, dynamic>>> fetchAgentOutputs(
      {int? agentId, String? status}) async {
    try {
      String url = '$baseUrl/agents/outputs';
      List<String> queryParams = [];
      if (agentId != null) queryParams.add('agent_id=$agentId');
      if (status != null) queryParams.add('status=$status');
      if (queryParams.isNotEmpty) url += '?${queryParams.join('&')}';

      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true && decoded['data'] is List) {
          return List<Map<String, dynamic>>.from(decoded['data']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 12. Approve Output
  Future<bool> approveOutput(int outputId) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/agents/outputs/$outputId/approve'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 13. Fetch Live Pending Sankalps
  Future<List<Map<String, dynamic>>> fetchSankalps() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/sankalps'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['sankalps'] is List) {
          return List<Map<String, dynamic>>.from(decoded['sankalps']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 14. Fetch Live Banners & Bookable Pujas
  Future<Map<String, dynamic>> fetchBannersAndPujas() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/banners'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        return {
          'banners': decoded['banners'] is List
              ? List<Map<String, dynamic>>.from(decoded['banners'])
              : <Map<String, dynamic>>[],
          'pujas': decoded['pujas'] is List
              ? List<Map<String, dynamic>>.from(decoded['pujas'])
              : <Map<String, dynamic>>[],
        };
      }
    } catch (_) {}
    return {
      'banners': <Map<String, dynamic>>[],
      'pujas': <Map<String, dynamic>>[]
    };
  }

  // 14b. Update Bookable Puja Price
  Future<bool> updatePujaPrice(int id, double price) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/puja/$id/price'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({'price': price}),
          )
          .timeout(const Duration(seconds: 10));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 15. Fetch Upcoming Festivals & Milestone Countdown
  Future<List<Map<String, dynamic>>> fetchFestivals() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/festivals'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['festivals'] is List) {
          return List<Map<String, dynamic>>.from(decoded['festivals']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 16. Schedule New Sacred Festival
  Future<bool> scheduleFestival({
    required String name,
    required String date,
    String deity = 'Vedic Devata',
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/festivals/schedule'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'name': name,
              'date': date,
              'deity': deity,
            }),
          )
          .timeout(const Duration(seconds: 10));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 17. Fetch B2B Leads Directory (with Category, City & Search)
  Future<Map<String, dynamic>> fetchB2bLeads(
      {String? city, String? category, String? search}) async {
    try {
      final queryParams = <String, String>{};
      if (city != null && city != 'all') queryParams['city'] = city;
      if (category != null && category != 'all') {
        queryParams['category'] = category;
      }
      if (search != null && search.trim().isNotEmpty) {
        queryParams['search'] = search.trim();
      }

      final uri = Uri.parse('$baseUrl/b2b/leads').replace(
          queryParameters: queryParams.isNotEmpty ? queryParams : null);
      final res = await http.get(uri).timeout(const Duration(seconds: 10));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        return {
          'total': decoded['total_leads'] ?? 0,
          'returned_count': decoded['returned_count'] ?? 0,
          'cities': decoded['cities'] is List
              ? List<Map<String, dynamic>>.from(decoded['cities'])
              : <Map<String, dynamic>>[],
          'categories': decoded['categories'] is List
              ? List<Map<String, dynamic>>.from(decoded['categories'])
              : <Map<String, dynamic>>[],
          'leads': decoded['leads'] is List
              ? List<Map<String, dynamic>>.from(decoded['leads'])
              : <Map<String, dynamic>>[],
        };
      }
    } catch (_) {}
    return {
      'total': 0,
      'returned_count': 0,
      'cities': <Map<String, dynamic>>[],
      'categories': <Map<String, dynamic>>[],
      'leads': <Map<String, dynamic>>[]
    };
  }

  // 18. Fetch B2B Proposal Pitch
  Future<Map<String, dynamic>?> fetchB2bPitch({int? leadId}) async {
    try {
      String url = '$baseUrl/b2b/pitch';
      if (leadId != null) url += '/$leadId';

      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        return decoded['pitch'] as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 19B. Scan Live Google Maps Places Radar (Lead Finder)
  Future<Map<String, dynamic>> scanB2bRadar({
    required String city,
    required String category,
    int limit = 20,
    String? customQuery,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/b2b/radar/scan'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'city': city,
              'category': category,
              'limit': limit,
              if (customQuery != null && customQuery.trim().isNotEmpty)
                'custom_query': customQuery.trim(),
            }),
          )
          .timeout(const Duration(seconds: 45));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>;
      } else {
        final err = jsonDecode(res.body);
        return {
          'status': res.statusCode,
          'success': false,
          'error': err['error'] ?? 'Radar scan failed'
        };
      }
    } catch (e) {
      return {'status': 500, 'success': false, 'error': e.toString()};
    }
  }

  // 19C. Update B2B Lead Status
  Future<bool> updateB2bLeadStatus({
    required int id,
    required String status,
    String? notes,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/b2b/status'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'id': id,
              'status': status,
              if (notes != null && notes.isNotEmpty) 'notes': notes,
            }),
          )
          .timeout(const Duration(seconds: 10));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 20. Send Omnichannel Broadcast (WhatsApp + Brevo + Push)
  Future<Map<String, dynamic>> sendOmnichannelBroadcast({
    required String headline,
    required String body,
    String channel = 'both',
    String segment = 'all',
    String? mediaUrl,
    String ctaText = 'Book Sacred Puja 🙏',
    String ctaUrl = 'https://onlinepuja.live',
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/growth/omnichannel-broadcast'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'headline': headline,
              'body': body,
              'channel': channel,
              'segment': segment,
              'media_url': mediaUrl,
              'cta_text': ctaText,
              'cta_url': ctaUrl,
            }),
          )
          .timeout(const Duration(seconds: 15));
      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>;
      }
    } catch (e) {
      return {'success': false, 'message': 'Network error: $e'};
    }
    return {'success': false, 'message': 'Broadcast request failed.'};
  }

  // 21. Fetch Live Blogs
  Future<List<Map<String, dynamic>>> fetchBlogs() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/blogs'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['blogs'] is List) {
          return List<Map<String, dynamic>>.from(decoded['blogs']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 22. Toggle Blog Status
  Future<bool> toggleBlog(int id) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/blogs/$id/toggle'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 23. Fetch Social Media Posts
  Future<List<Map<String, dynamic>>> fetchSocialPosts(
      {String? platform}) async {
    try {
      String url = '$baseUrl/social/posts';
      if (platform != null && platform != 'all') url += '?platform=$platform';
      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['posts'] is List) {
          return List<Map<String, dynamic>>.from(decoded['posts']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 24. Publish Social Post Now
  Future<bool> publishSocialNow(int id) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/social/$id/publish'),
        headers: {'Content-Type': 'application/json'},
      ).timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 24b. Fetch Social Analytics & KPIs
  Future<Map<String, dynamic>?> fetchSocialAnalytics() async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/social/analytics'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 10));
      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 24c. Update Social Post
  Future<bool> updateSocialPost(int id,
      {String? caption, String? hashtags, String? scheduledAt}) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/social/posts/$id/update'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              if (caption != null) 'caption': caption,
              if (hashtags != null) 'hashtags': hashtags,
              if (scheduledAt != null) 'scheduled_at': scheduledAt,
            }),
          )
          .timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 24d. Generate AI Visual Banner for Post
  Future<String?> generateSocialPostBanner(int id, {String? prompt}) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/social/posts/$id/generate-banner'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              if (prompt != null) 'prompt': prompt,
            }),
          )
          .timeout(const Duration(seconds: 25));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        return decoded['image_url']?.toString();
      }
    } catch (_) {}
    return null;
  }

  // 24c. Create & Queue Custom Social Post
  Future<bool> createSocialPost({
    required String platform,
    required String caption,
    String? hashtags,
    String? scheduleAt,
    bool generateAiImage = false,
    String? imagePrompt,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/social/posts/create'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'platform': platform,
              'caption': caption,
              'hashtags': hashtags ?? '',
              'schedule_at': scheduleAt,
              'generate_ai_image': generateAiImage,
              'image_prompt': imagePrompt ?? '',
            }),
          )
          .timeout(const Duration(seconds: 25));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 24d. Retry Failed Social Post
  Future<bool> retrySocialPost(int id) async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/social/posts/$id/retry'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
      ).timeout(const Duration(seconds: 25));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 24e. Broadcast 9:16 Sacred Reel Fanout (YouTube Shorts + Instagram Reels + Facebook Reels)
  Future<Map<String, dynamic>?> broadcastReelFanout({
    String topic = 'Kashi Vishwanath Aarti',
    String hook = 'Har Har Mahadev',
    String script = '',
    bool publishNow = false,
    String engine = 'ffmpeg',
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/social/generate-reel'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'topic': topic,
              'hook': hook,
              'script': script,
              'publish_now': publishNow,
              'engine': engine,
            }),
          )
          .timeout(const Duration(seconds: 60));
      final body = jsonDecode(res.body);
      if (body is Map<String, dynamic>) return body;
    } catch (_) {}
    return null;
  }

  Future<Map<String, dynamic>?> saveVideoEpisode(
      Map<String, dynamic> episode) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/social/video-episodes'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode(episode),
          )
          .timeout(const Duration(seconds: 20));
      final body = jsonDecode(res.body);
      if (body is Map<String, dynamic>) return body;
    } catch (_) {}
    return null;
  }

  Future<List<Map<String, dynamic>>> listVideoEpisodes() async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/social/video-episodes'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 20));
      final body = jsonDecode(res.body);
      if (body['episodes'] is List) {
        return List<Map<String, dynamic>>.from(body['episodes']);
      }
    } catch (_) {}
    return [];
  }

  Future<Map<String, dynamic>?> getSocialVideoJob(int jobId) async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/social/video-jobs/$jobId'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 15));
      final body = jsonDecode(res.body);
      if (body is Map<String, dynamic>) return body;
    } catch (_) {}
    return null;
  }

  // 24f. Synthesize 1080p Master Devotional Video (Aarti/Stotram) to YouTube Channel
  Future<Map<String, dynamic>?> synthesizeMasterDevotionalVideo({
    String type = 'aarti',
    bool publish = true,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/social/synthesize-master-video'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'type': type,
              'publish': publish,
            }),
          )
          .timeout(const Duration(seconds: 120));
      final body = jsonDecode(res.body);
      if (body is Map<String, dynamic>) return body;
    } catch (_) {}
    return null;
  }

  // 24g. Test Connected Social Channel Health
  Future<Map<String, dynamic>?> testSocialChannel(int accountId) async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/social/channels/$accountId/test'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 15));
      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 25. Fetch Master Bookings Ledger
  Future<List<Map<String, dynamic>>> fetchMasterBookings(
      {String? type, String? status}) async {
    try {
      String url = '$baseUrl/bookings';
      List<String> q = [];
      if (type != null && type != 'all') q.add('type=$type');
      if (status != null && status != 'all') q.add('status=$status');
      if (q.isNotEmpty) url += '?${q.join('&')}';

      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['bookings'] is List) {
          return List<Map<String, dynamic>>.from(decoded['bookings']);
        }
      }
    } catch (_) {}
    return [];
  }

  // 26. Fetch CRM Contacts (Devotees & Astrologers)
  Future<Map<String, dynamic>> fetchContacts(
      {String type = 'all', String search = ''}) async {
    try {
      String url = '$baseUrl/contacts?type=$type';
      if (search.isNotEmpty) url += '&search=${Uri.encodeComponent(search)}';
      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return {'success': false, 'contacts': [], 'summary': {}};
  }

  // 27. Fetch Contact Detail
  Future<Map<String, dynamic>?> fetchContactDetail(String id) async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/contacts/$id'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return null;
  }

  // 28. Fetch WhatsApp Gateway Status
  Future<Map<String, dynamic>> fetchWhatsappStatus(
      {bool requestQr = false}) async {
    try {
      String url = '$baseUrl/whatsapp/status';
      if (requestQr) url += '?request_qr=true';
      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return {
      'success': false,
      'is_connected': false,
      'connection_state': 'offline'
    };
  }

  // 28b. Fetch Pairing Code
  Future<Map<String, dynamic>> fetchWhatsappPairingCode(
      {String phone = '917007158014'}) async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/whatsapp/pair-code?phone=$phone'))
          .timeout(const Duration(seconds: 15));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return {'ok': false};
  }

  // 28c. Restart WhatsApp Instance
  Future<bool> restartWhatsappInstance() async {
    try {
      final res = await http
          .post(Uri.parse('$baseUrl/whatsapp/restart'))
          .timeout(const Duration(seconds: 15));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 29. Fetch WhatsApp Threads
  Future<List<Map<String, dynamic>>> fetchWhatsappThreads(
      {String search = ''}) async {
    try {
      String url = '$baseUrl/whatsapp/threads';
      if (search.isNotEmpty) url += '?search=${Uri.encodeComponent(search)}';
      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 15));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map && decoded['threads'] is List) {
          return (decoded['threads'] as List)
              .map((t) {
                if (t is Map) {
                  return Map<String, dynamic>.from(t);
                }
                return <String, dynamic>{};
              })
              .where((m) => m.isNotEmpty)
              .toList();
        }
      }
    } catch (_) {}
    return [];
  }

  // 30. Fetch WhatsApp Messages for Thread
  Future<List<Map<String, dynamic>>> fetchWhatsappMessages(
    String jid, {
    int limit = 80,
    bool isPoll = false,
  }) async {
    try {
      final url =
          '$baseUrl/whatsapp/messages/${Uri.encodeComponent(jid)}?limit=$limit${isPoll ? '&poll=1' : ''}';
      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map && decoded['messages'] is List) {
          return (decoded['messages'] as List)
              .map((m) {
                if (m is Map) {
                  return Map<String, dynamic>.from(m);
                }
                return <String, dynamic>{};
              })
              .where((m) => m.isNotEmpty)
              .toList();
        }
      }
    } catch (_) {}
    return [];
  }

  // 31. Send WhatsApp Message
  Future<bool> sendWhatsappMessage({
    required String jid,
    required String message,
    String? phone,
    String? mediaUrl,
    String? mediaType,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/whatsapp/send'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'jid': jid,
              if (phone != null && phone.isNotEmpty) 'phone': phone,
              'message': message,
              if (mediaUrl != null && mediaUrl.isNotEmpty)
                'media_url': mediaUrl,
              if (mediaType != null) 'media_type': mediaType,
            }),
          )
          .timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map) {
          return decoded['dispatched'] == true && decoded['success'] != false;
        }
        return true;
      }
      return false;
    } catch (_) {
      return false;
    }
  }

  // 32. Toggle AI Bot on WhatsApp Thread
  Future<bool> toggleWhatsappAi(
      {required String jid, required bool enable}) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/whatsapp/toggle-ai'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'jid': jid,
              'is_ai_handling': enable,
            }),
          )
          .timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 32b. Persist Devotee Pipeline Stage
  Future<bool> updateWhatsappStage(
      {required String jid, required String stage}) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/whatsapp/stage'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'jid': jid,
              'stage': stage,
            }),
          )
          .timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 33. Fetch Leads Pipeline
  Future<Map<String, dynamic>> fetchLeads(
      {String stage = 'all', String search = ''}) async {
    try {
      String url = '$baseUrl/leads?stage=$stage';
      if (search.isNotEmpty) url += '&search=${Uri.encodeComponent(search)}';
      final res =
          await http.get(Uri.parse(url)).timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return {'success': false, 'leads': [], 'summary': {}};
  }

  // 34. Create Lead
  Future<bool> createLead(Map<String, dynamic> data) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/leads'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode(data),
          )
          .timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 35. Update Lead Stage
  Future<bool> updateLeadStage(int id, String stage) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/leads/$id/stage'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({'stage': stage}),
          )
          .timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 36. Add Lead Note
  Future<bool> addLeadNote(int id, String note) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/leads/$id/note'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({'note': note}),
          )
          .timeout(const Duration(seconds: 8));
      return res.statusCode == 200;
    } catch (_) {
      return false;
    }
  }

  // 37. Fetch Real Marketing & Growth Campaigns Telemetry
  Future<Map<String, dynamic>> fetchCampaignAutomations() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/campaigns'))
          .timeout(const Duration(seconds: 8));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return {'success': false, 'channels': [], 'campaigns': []};
  }

  // 38. Trigger Campaign Automation
  Future<bool> triggerCampaignAutomation(String campaignId) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/campaigns/trigger'),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({'id': campaignId}),
          )
          .timeout(const Duration(seconds: 20));
      if (res.statusCode != 200) return false;
      final decoded = jsonDecode(res.body);
      return decoded is Map && decoded['success'] == true;
    } catch (_) {
      return false;
    }
  }

  // 🔮 Master AI Executive Assistant & Ops Copilot
  Future<Map<String, dynamic>?> chatWithMasterAi(String message,
      {List<Map<String, String>>? history}) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/ai/chat'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'message': message,
              'history': history ?? [],
            }),
          )
          .timeout(const Duration(seconds: 30));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true) {
          return Map<String, dynamic>.from(decoded);
        }
      }
    } catch (e) {
      // Return offline graceful response
    }
    return null;
  }

  // 🪔 Save Devotee Sacred Gotra Vault & Family Members
  Future<bool> updateGotraVault(
    String contactId, {
    required String gotra,
    String? kuldevta,
    List<Map<String, dynamic>>? familyMembers,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/contacts/devotee/$contactId/gotra-vault'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'gotra': gotra,
              'kuldevta': kuldevta ?? '',
              'family_members': familyMembers ?? [],
            }),
          )
          .timeout(const Duration(seconds: 10));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        return decoded['success'] == true;
      }
    } catch (_) {}
    return false;
  }

  // 🚩 Assign Pandit to Lead
  Future<bool> assignPanditToLead(int leadId, int panditId) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/leads/$leadId/assign-pandit'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'pandit_id': panditId}),
          )
          .timeout(const Duration(seconds: 10));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        return decoded['success'] == true;
      }
    } catch (_) {}
    return false;
  }

  // 📜 Generate 1-Click Sankalp Patra for Pandit Handover
  Future<Map<String, dynamic>?> generateSankalpPatra(String contactId) async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/contacts/devotee/$contactId/sankalp-patra'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 10));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true && decoded['sankalp_patra'] != null) {
          return Map<String, dynamic>.from(decoded['sankalp_patra']);
        }
      }
    } catch (_) {}
    return null;
  }

  // 🤖 PAPERCLIP AUTONOMOUS AI ENGINE (MULTI-BUSINESS SQUAD)
  // ===============================================

  Future<List<Map<String, dynamic>>> fetchPaperclipCompanies() async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/paperclip/companies'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 10));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['ok'] == true && decoded['companies'] is List) {
          return List<Map<String, dynamic>>.from(decoded['companies']);
        }
      }
    } catch (_) {}
    return [];
  }

  Future<List<Map<String, dynamic>>> fetchPaperclipActivity(
      {String? companyId}) async {
    try {
      String url = '$baseUrl/paperclip/activity';
      if (companyId != null) url += '?company_id=$companyId';
      final res = await http.get(
        Uri.parse(url),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 12));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['ok'] == true) {
          final rawActivities = decoded['activities'] ?? decoded['activity'];
          if (rawActivities is List) {
            return rawActivities
                .whereType<Map>()
                .map((item) => Map<String, dynamic>.from(item))
                .toList();
          }
          if (rawActivities is Map) {
            final nested = rawActivities['activities'] ??
                rawActivities['data'] ??
                rawActivities['items'];
            if (nested is List) {
              return nested
                  .whereType<Map>()
                  .map((item) => Map<String, dynamic>.from(item))
                  .toList();
            }
          }
        }
      }
    } catch (_) {}
    return [];
  }

  Future<List<Map<String, dynamic>>> fetchPaperclipReports(
      {String? companyId}) async {
    try {
      String url = '$baseUrl/paperclip/reports';
      if (companyId != null) url += '?company_id=$companyId';
      final res = await http.get(
        Uri.parse(url),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 12));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['ok'] == true && decoded['reports'] is List) {
          return List<Map<String, dynamic>>.from(decoded['reports']);
        }
      }
    } catch (_) {}
    return [];
  }

  Future<Map<String, dynamic>?> fetchPaperclipOverview(
      {String? companyId}) async {
    try {
      String url = '$baseUrl/paperclip/overview';
      if (companyId != null) url += '?company_id=$companyId';
      final res = await http.get(
        Uri.parse(url),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 12));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  Future<List<dynamic>?> fetchPaperclipAgents({String? companyId}) async {
    try {
      String url = '$baseUrl/paperclip/agents';
      if (companyId != null) url += '?company_id=$companyId';
      final res = await http.get(
        Uri.parse(url),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 12));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded != null && decoded['agents'] is List) {
          return decoded['agents'] as List<dynamic>;
        }
      }
    } catch (_) {}
    return null;
  }

  Future<List<dynamic>?> fetchPaperclipIssues({String? companyId}) async {
    try {
      String url = '$baseUrl/paperclip/issues';
      if (companyId != null) url += '?company_id=$companyId';
      final res = await http.get(
        Uri.parse(url),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 12));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded != null && decoded['issues'] is List) {
          return decoded['issues'] as List<dynamic>;
        }
      }
    } catch (_) {}
    return null;
  }

  Future<List<Map<String, dynamic>>> fetchPaperclipRoutines() async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/paperclip/routines'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded != null && decoded['ok'] == true && decoded['routines'] is List) {
          return (decoded['routines'] as List)
              .whereType<Map>()
              .map((item) => Map<String, dynamic>.from(item))
              .toList();
        }
      }
    } catch (_) {}
    return [];
  }

  Future<List<Map<String, dynamic>>> fetchPaperclipHeartbeatRuns({
    String? agentId,
    int limit = 50,
  }) async {
    try {
      final qs = <String, String>{'limit': '$limit'};
      if (agentId != null && agentId.isNotEmpty) qs['agentId'] = agentId;
      final url = Uri.parse('$baseUrl/paperclip/heartbeat-runs')
          .replace(queryParameters: qs);
      final res = await http.get(
        url,
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded != null && decoded['ok'] == true) {
          final raw = decoded['runs'];
          if (raw is List) {
            return raw
                .whereType<Map>()
                .map((item) => Map<String, dynamic>.from(item))
                .toList();
          }
          if (raw is Map) {
            final nested = raw['runs'] ?? raw['data'] ?? raw['items'];
            if (nested is List) {
              return nested
                  .whereType<Map>()
                  .map((item) => Map<String, dynamic>.from(item))
                  .toList();
            }
          }
        }
      }
    } catch (_) {}
    return [];
  }

  Future<Map<String, dynamic>?> dispatchPaperclipMission({
    required String title,
    String description = '',
    String priority = 'high',
    String? assigneeId,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/paperclip/dispatch'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'title': title,
              'description': description,
              'priority': priority,
              if (assigneeId != null) 'assigneeId': assigneeId,
            }),
          )
          .timeout(const Duration(seconds: 15));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  Future<bool> togglePaperclipAgentPause({
    required String agentId,
    required bool pause,
    String? reason,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/paperclip/pause-agent'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'agentId': agentId,
              'pause': pause,
              if (reason != null) 'reason': reason,
            }),
          )
          .timeout(const Duration(seconds: 15));

      if (res.statusCode != 200) return false;
      final decoded = jsonDecode(res.body);
      return decoded is Map && decoded['ok'] == true;
    } catch (_) {}
    return false;
  }

  // 🔓 34c. Unblock & Retry Blocked Mission
  Future<bool> unblockPaperclipIssue(String issueId) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/paperclip/unblock-issue'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'issueId': issueId}),
          )
          .timeout(const Duration(seconds: 15));

      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        return decoded['ok'] == true;
      }
    } catch (_) {}
    return false;
  }

  // 🔍 34d. Fetch Detailed Issue Diagnostics & Deliverables
  Future<Map<String, dynamic>?> fetchPaperclipIssueDetails(
      String issueId) async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/paperclip/issue-details/$issueId'),
        headers: {'Accept': 'application/json'},
      ).timeout(const Duration(seconds: 15));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 📄 34e. Fetch Attachment Deliverable Markdown
  Future<String?> fetchPaperclipAttachment(String attachmentId) async {
    try {
      final res = await http.get(
        Uri.parse('$baseUrl/paperclip/attachment/$attachmentId'),
        headers: {'Accept': 'text/plain'},
      ).timeout(const Duration(seconds: 15));

      if (res.statusCode == 200) {
        return res.body;
      }
    } catch (_) {}
    return null;
  }

  // 💬 34f. Direct 1-on-1 Strategic Chat with Agent
  Future<Map<String, dynamic>?> sendAgentChatMessage({
    required String agentId,
    required String message,
    String? agentName,
    List<Map<String, String>>? history,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/paperclip/agent-chat'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'agentId': agentId,
              'agentName': agentName,
              'message': message,
              'history': history ?? [],
            }),
          )
          .timeout(const Duration(seconds: 45));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      } else {
        try {
          final errBody = jsonDecode(res.body);
          if (errBody is Map<String, dynamic>) {
            return errBody;
          }
        } catch (_) {}
        return {'ok': false, 'error': 'Server returned HTTP ${res.statusCode}'};
      }
    } catch (e) {
      return {
        'ok': false,
        'error': 'Connection timeout or network latency. Please retry.'
      };
    }
  }

  // 📥 34g. Sync Agent Deliverable into Live CMS / Editorial Board
  Future<Map<String, dynamic>?> syncDeliverableToApp({
    required String title,
    required String content,
    required String type, // blog, reel, campaign
    bool publish = false,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/paperclip/sync-deliverable'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'title': title,
              'content': content,
              'type': type,
              'publish': publish,
            }),
          )
          .timeout(const Duration(seconds: 15));

      if (res.statusCode == 200) {
        return jsonDecode(res.body) as Map<String, dynamic>?;
      }
    } catch (_) {}
    return null;
  }

  // 💱 35. Fetch Puja Financial Hub & Ledger Overview
  Future<Map<String, dynamic>?> fetchFinanceOverview() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/finance/overview'))
          .timeout(const Duration(seconds: 10));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true && decoded['data'] != null) {
          return Map<String, dynamic>.from(decoded['data']);
        }
      }
    } catch (_) {}
    return null;
  }

  // 🪔 36. Caller ID Lookup: Devotee & Client Dossier
  Future<Map<String, dynamic>?> lookupDevoteeByPhone(String phone) async {
    try {
      final clean = phone.replaceAll(RegExp(r'[^0-9]'), '');
      if (clean.length < 4) return null;
      final res = await http
          .get(Uri.parse(
              '$baseUrl/contacts?search=${Uri.encodeComponent(clean)}'))
          .timeout(const Duration(seconds: 6));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['contacts'] is List &&
            (decoded['contacts'] as List).isNotEmpty) {
          return Map<String, dynamic>.from(decoded['contacts'][0]);
        }
      }
    } catch (_) {}
    return null;
  }

  // 📧 37. Fetch Brevo Email Campaigns & Audience Lists Overview
  Future<Map<String, dynamic>?> fetchEmailOverview() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/email/overview'))
          .timeout(const Duration(seconds: 10));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true && decoded['data'] != null) {
          return Map<String, dynamic>.from(decoded['data']);
        }
      }
    } catch (_) {}
    return null;
  }

  // 🔄 38. Sync Devotees or B2B Partners to Brevo Email Audience
  Future<Map<String, dynamic>> syncEmailContacts(
      {String target = 'devotees'}) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/email/sync'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'target': target}),
          )
          .timeout(const Duration(seconds: 25));

      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return {
      'success': false,
      'message': 'Failed to communicate with Brevo service.'
    };
  }

  // 39. Fetch B2B WhatsApp Campaign Cockpit Data
  Future<Map<String, dynamic>?> fetchB2bCampaignCockpit() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/campaigns/b2b/cockpit'))
          .timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded['success'] == true && decoded['data'] != null) {
          return Map<String, dynamic>.from(decoded['data']);
        }
      }
    } catch (_) {}
    return null;
  }

  // ⚡ 40. Mark B2B Lead as Contacted & Fetch Next Lead for Fast-Runner
  Future<Map<String, dynamic>?> markB2bLeadContacted({
    required int id,
    String? notes,
    String category = 'travel_agency',
    String? templateBody,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/campaigns/b2b/mark-contacted'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'id': id,
              'notes': notes ?? 'Contacted via Speed-Dial Campaign Runner',
              'category': category,
              'template_body': templateBody,
            }),
          )
          .timeout(const Duration(seconds: 10));

      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return null;
  }

  // 📱 41. Fetch WhatsApp QR Code or Connection State
  Future<Map<String, dynamic>?> fetchWhatsAppQr() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/whatsapp/status?request_qr=true'))
          .timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return null;
  }

  // 📜 42. Generate Vedic Janampatri Kundli PDF & Dispatch via WhatsApp
  Future<Map<String, dynamic>?> generateKundliPdf({
    required String name,
    required String dob,
    required String tob,
    String gender = 'Male',
    String pob = 'Varanasi, UP',
    String? phone,
    bool dispatchWhatsapp = true,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/kundli/generate-pdf'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'name': name,
              'gender': gender,
              'dob': dob,
              'tob': tob,
              'pob': pob,
              'phone': phone,
              'dispatch_whatsapp': dispatchWhatsapp,
            }),
          )
          .timeout(const Duration(seconds: 25));

      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return null;
  }

  // 👥 43. Fetch Team Members List
  Future<Map<String, dynamic>?> fetchTeamList() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/team'))
          .timeout(const Duration(seconds: 10));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return null;
  }

  // 👥 44. Fetch Team Roles and Available Modules
  Future<Map<String, dynamic>?> fetchTeamRolesAndModules() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/team/roles'))
          .timeout(const Duration(seconds: 10));
      if (res.statusCode == 200) {
        return Map<String, dynamic>.from(jsonDecode(res.body));
      }
    } catch (_) {}
    return null;
  }

  // 👥 45. Create Team Member with Granular Permissions
  Future<Map<String, dynamic>> createTeamMember({
    required String name,
    required String email,
    String? contactNo,
    String? password,
    required int roleId,
    List<String> permissions = const [],
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/team/create'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'name': name.trim(),
              'email': email.trim(),
              'contactNo': contactNo?.trim(),
              'password': password,
              'roleId': roleId,
              'permissions': permissions,
            }),
          )
          .timeout(const Duration(seconds: 15));

      final decoded = jsonDecode(res.body);
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (e) {
      return {'ok': false, 'error': e.toString()};
    }
    return {'ok': false, 'error': 'Server communication error'};
  }

  // 👥 46. Update Team Member Profile & Permissions
  Future<Map<String, dynamic>> updateTeamMember({
    required int id,
    required String name,
    required String email,
    String? contactNo,
    String? password,
    required int roleId,
    List<String> permissions = const [],
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/team/update'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'id': id,
              'name': name.trim(),
              'email': email.trim(),
              'contactNo': contactNo?.trim(),
              'password': password,
              'roleId': roleId,
              'permissions': permissions,
            }),
          )
          .timeout(const Duration(seconds: 15));

      final decoded = jsonDecode(res.body);
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (e) {
      return {'ok': false, 'error': e.toString()};
    }
    return {'ok': false, 'error': 'Server communication error'};
  }

  // 👥 47. Toggle Active/Suspended Status of Team Member
  Future<Map<String, dynamic>> toggleTeamMemberStatus({
    required int id,
    required bool isActive,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/team/toggle-status'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'id': id,
              'isActive': isActive,
            }),
          )
          .timeout(const Duration(seconds: 10));

      final decoded = jsonDecode(res.body);
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (e) {
      return {'ok': false, 'error': e.toString()};
    }
    return {'ok': false, 'error': 'Server communication error'};
  }

  // 👥 48. Soft Delete Team Member
  Future<Map<String, dynamic>> deleteTeamMember(int id) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/team/delete'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'id': id}),
          )
          .timeout(const Duration(seconds: 10));

      final decoded = jsonDecode(res.body);
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (e) {
      return {'ok': false, 'error': e.toString()};
    }
    return {'ok': false, 'error': 'Server communication error'};
  }

  // Build a copy preview without dispatching any messages.
  Future<Map<String, dynamic>> previewFestivalCampaign(int festivalId) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/growth/festival-campaign-preview'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'festival_id': festivalId}),
          )
          .timeout(const Duration(seconds: 12));
      final decoded = jsonDecode(res.body);
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (_) {}
    return {
      'success': false,
      'message':
          'Could not load the campaign preview. Check your connection and try again.'
    };
  }

  // 49. Fetch Real Keyword Intelligence & Clusters
  Future<Map<String, dynamic>?> fetchKeywordIntel(
      {int limit = 60, String? cluster}) async {
    try {
      var uri = Uri.parse('$baseUrl/growth/keyword-intel?limit=$limit');
      if (cluster != null && cluster.isNotEmpty) {
        uri = Uri.parse(
            '$baseUrl/growth/keyword-intel?limit=$limit&cluster=${Uri.encodeComponent(cluster)}');
      }
      final res = await http.get(uri).timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map) {
          return Map<String, dynamic>.from(decoded);
        }
      }
    } catch (_) {}
    return null;
  }

  // 📈 50. Fetch Multi-Horizon Predictive Traffic Forecast
  Future<Map<String, dynamic>?> fetchTrafficForecast({int days = 60}) async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/growth/traffic-forecast?days=$days'))
          .timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map && decoded['data'] != null) {
          return Map<String, dynamic>.from(decoded['data']);
        }
      }
    } catch (_) {}
    return null;
  }

  // 📈 51. Fetch Live Growth Goal Audits
  Future<Map<String, dynamic>?> fetchGoalStatus() async {
    try {
      final res = await http
          .get(Uri.parse('$baseUrl/growth/goal-status'))
          .timeout(const Duration(seconds: 12));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map && decoded['data'] != null) {
          return Map<String, dynamic>.from(decoded['data']);
        }
      }
    } catch (_) {}
    return null;
  }

  // 📈 52. Trigger Autonomous Remediation Catchup
  Future<Map<String, dynamic>?> triggerCatchup() async {
    try {
      final res = await http.post(
        Uri.parse('$baseUrl/growth/trigger-catchup'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
      ).timeout(const Duration(seconds: 25));
      if (res.statusCode == 200) {
        final decoded = jsonDecode(res.body);
        if (decoded is Map) {
          return Map<String, dynamic>.from(decoded);
        }
      }
    } catch (_) {}
    return null;
  }

  // 53. Dispatch opted-in WhatsApp Devotee Broadcast
  Future<Map<String, dynamic>> dispatchWhatsappDevoteeBlast({
    required String message,
    String? mediaUrl,
    int limit = 25,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/growth/whatsapp-devotee-blast'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'message': message,
              if (mediaUrl != null && mediaUrl.isNotEmpty)
                'media_url': mediaUrl,
              'limit': limit,
            }),
          )
          .timeout(const Duration(seconds: 35));

      final decoded = jsonDecode(res.body);
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (e) {
      return {'ok': false, 'error': e.toString()};
    }
    return {'ok': false, 'error': 'Server communication error'};
  }

  // 54. Send to one opted-in imported contact and upsert CRM state
  Future<Map<String, dynamic>> sendImportedWhatsappContact({
    required String phone,
    String name = '',
    required String message,
    String? mediaUrl,
    bool saveToCrm = true,
  }) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/growth/whatsapp-import-send'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({
              'phone': phone,
              if (name.isNotEmpty) 'name': name,
              'message': message,
              if (mediaUrl != null && mediaUrl.isNotEmpty)
                'media_url': mediaUrl,
              'save_to_crm': saveToCrm,
            }),
          )
          .timeout(const Duration(seconds: 20));
      final decoded = jsonDecode(res.body);
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (e) {
      return {'dispatched': false, 'error': e.toString()};
    }
    return {'dispatched': false, 'error': 'Network error'};
  }

  // 📥 55. Bulk Sync Parsed CSV/VCF Contacts to Backend CRM
  Future<Map<String, dynamic>> syncImportedContactsToCrm(
      List<Map<String, String>> contacts) async {
    try {
      final res = await http
          .post(
            Uri.parse('$baseUrl/growth/import-contacts'),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json'
            },
            body: jsonEncode({'contacts': contacts}),
          )
          .timeout(const Duration(seconds: 25));
      final decoded = jsonDecode(res.body);
      if (decoded is Map) {
        return Map<String, dynamic>.from(decoded);
      }
    } catch (e) {
      return {'success': false, 'error': e.toString()};
    }
    return {'success': false, 'error': 'Network error'};
  }
}
