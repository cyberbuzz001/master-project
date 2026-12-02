export type RpmLang = "en" | "hi";

export interface QuestionTranslation {
  sectionTitle: string;
  question: string;
  help?: string;
  options: Record<string, string>;
}

export const HI_QUESTIONS: Record<string, QuestionTranslation> = {
  q1_income_source: {
    sectionTitle: "अनुभाग 1: वित्तीय प्रोफ़ाइल",
    question: "1. आपकी आय का मुख्य स्रोत क्या है?",
    options: {
      salaried: "नौकरी / वेतनभोगी",
      business: "व्यवसाय या स्वरोज़गार",
      investment: "किराया या निवेश से आय",
      pension: "पेंशन या सेवानिवृत्ति आय",
      freelance: "फ्रीलांसिंग या कमीशन आधारित आय",
      other: "अन्य",
      no_income: "कोई नियमित आय नहीं",
    },
  },
  q2_income_stability: {
    sectionTitle: "अनुभाग 1: वित्तीय प्रोफ़ाइल",
    question: "2. आपकी मासिक आय कितनी स्थिर है?",
    options: {
      highly_stable: "अत्यधिक स्थिर आय और पर्याप्त मासिक बचत",
      steady: "नियमित वेतन या व्यवसाय आय और मध्यम बचत",
      variable: "परिवर्तनशील आय और कभी-कभार बचत",
      irregular: "अनियमित आय; खर्च अनिश्चित हैं",
    },
  },
  q3_monthly_surplus: {
    sectionTitle: "अनुभाग 1: वित्तीय प्रोफ़ाइल",
    question: "3. आवश्यक खर्चों के बाद आपकी मासिक आय का लगभग कितना हिस्सा बचता है?",
    options: {
      gt_40: "40% से अधिक",
      "21_40": "21%–40%",
      "10_20": "10%–20%",
      lt_10: "10% से कम",
      no_surplus: "कोई नियमित अधिशेष (बचत) नहीं",
    },
  },
  q4_emergency_fund: {
    sectionTitle: "अनुभाग 1: वित्तीय प्रोफ़ाइल",
    question: "4. आपकी आपातकालीन बचत कितने महीनों के आवश्यक जीवन-यापन खर्चों को पूरा कर सकती है?",
    options: {
      gt_6m: "6 महीने से अधिक",
      "3_6m": "3–6 महीने",
      "1_3m": "1–3 महीने",
      lt_1m: "1 महीने से कम",
      none: "कोई अलग आपातकालीन बचत नहीं",
    },
  },
  q5_capital_share: {
    sectionTitle: "अनुभाग 1: वित्तीय प्रोफ़ाइल",
    question: "5. आपकी प्रस्तावित ट्रेडिंग पूंजी आपकी कुल तरल बचत और निवेश का कितना हिस्सा है?",
    options: {
      lt_10: "10% से कम",
      "10_20": "10%–20%",
      "20_50": "20%–50%",
      not_sure: "निश्चित नहीं",
      gt_50: "50% से अधिक",
    },
  },
  q6_trading_objective: {
    sectionTitle: "अनुभाग 2: ट्रेडिंग उद्देश्य और जोखिम क्षमता",
    question: "6. ट्रेडिंग करने का आपका मुख्य उद्देश्य क्या है?",
    options: {
      speculative: "उच्च-जोखिम वाले अल्पकालिक अवसर",
      short_term: "अल्पकालिक ट्रेडिंग मुनाफ़ा",
      supplementary: "अतिरिक्त आय",
      wealth_creation: "दीर्घकालिक संपत्ति निर्माण",
      learning: "वित्तीय बाज़ारों को सीखना",
      preservation: "पूंजी की सुरक्षा",
    },
  },
  q7_liquidity_horizon: {
    sectionTitle: "अनुभाग 2: ट्रेडिंग उद्देश्य और जोखिम क्षमता",
    question: "7. ट्रेडिंग में लगाई गई धनराशि की आपको कब आवश्यकता होगी?",
    options: {
      gt_5y: "5 वर्ष से अधिक",
      "3_5y": "3–5 वर्ष",
      "1_3y": "1–3 वर्ष",
      "3_12m": "3–12 महीने",
      lt_3m: "3 महीने के भीतर",
    },
  },
  q8_loss_impact: {
    sectionTitle: "अनुभाग 2: ट्रेडिंग उद्देश्य और जोखिम क्षमता",
    question: "8. यदि आपकी पूरी प्रस्तावित ट्रेडिंग पूंजी समाप्त हो जाए, तो आपकी वित्तीय स्थिति पर क्या प्रभाव पड़ेगा?",
    help: "अनिवार्य उपयुक्तता मापदंड: यह सुनिश्चित करता है कि जोखिम में लगाई गई पूंजी केवल अतिरिक्त बचत हो।",
    options: {
      manageable: "मेरे आवश्यक खर्च और वित्तीय लक्ष्य संभाले जा सकेंगे",
      discretionary: "मेरे अतिरिक्त (गैर-जरूरी) खर्च प्रभावित होंगे",
      postpone_goals: "मुझे महत्वपूर्ण वित्तीय लक्ष्य टालने पड़ेंगे",
      use_emergency_borrow: "मुझे आपातकालीन बचत का उपयोग करना होगा या उधार लेना पड़ेगा",
      struggle_expenses: "मुझे आवश्यक खर्च पूरे करने में कठिनाई होगी",
    },
  },
  q9_drawdown_tolerance: {
    sectionTitle: "अनुभाग 2: ट्रेडिंग उद्देश्य और जोखिम क्षमता",
    question: "9. अपनी रणनीति पर पुनर्विचार करने से पहले आप अपने ट्रेडिंग पोर्टफोलियो में कितने प्रतिशत गिरावट सहन कर सकते हैं?",
    options: {
      gt_20: "20% से अधिक",
      "11_20": "11%–20%",
      "6_10": "6%–10%",
      "3_5": "3%–5%",
      lt_3: "3% से कम",
      not_sure: "निश्चित नहीं",
    },
  },
  q10_consecutive_losses: {
    sectionTitle: "अनुभाग 2: ट्रेडिंग उद्देश्य और जोखिम क्षमता",
    question: "10. यदि आपके ट्रेडिंग पोर्टफोलियो में लगातार नुकसान हो, तो आप क्या करेंगे?",
    options: {
      stop_review: "ट्रेडिंग रोककर अपने वित्तीय जोखिम की समीक्षा करूँगा/करूँगी",
      reduce_size: "पोज़िशन का आकार कम करूँगा/करूँगी",
      follow_plan: "अपनी पूर्व-निर्धारित ट्रेडिंग योजना का पालन जारी रखूँगा/रखूँगी",
      overtrade: "नुकसान की भरपाई के लिए अधिक ट्रेडिंग करूँगा/करूँगी",
      martingale: "तेज़ी से नुकसान भरने के लिए पोज़िशन का आकार बढ़ाऊँगा/बढ़ाऊँगी",
    },
  },
  q11_instruments_traded: {
    sectionTitle: "अनुभाग 3: ट्रेडिंग अनुभव और ज्ञान",
    question: "11. आपने वास्तविक पूंजी से पहले किन वित्तीय साधनों में ट्रेड किया है? (सभी लागू विकल्प चुनें)",
    help: "वे सभी विकल्प चुनें जिनमें आपने वास्तविक पूंजी से ट्रेड किया है। यदि पहली बार है तो 'कोई नहीं' चुनें।",
    options: {
      eq_delivery: "इक्विटी डिलीवरी",
      eq_intraday: "इक्विटी इंट्राडे",
      mf_etf: "म्यूचुअल फंड या ईटीएफ",
      index_options: "इंडेक्स ऑप्शंस — निफ्टी / बैंक निफ्टी",
      stock_options: "स्टॉक ऑप्शंस",
      stock_futures: "स्टॉक फ्यूचर्स",
      index_futures: "इंडेक्स फ्यूचर्स",
      mcx_commodities: "कमोडिटी डेरिवेटिव्स — MCX",
      none: "कोई नहीं",
    },
  },
  q12_experience_duration: {
    sectionTitle: "अनुभाग 3: ट्रेडिंग अनुभव और ज्ञान",
    question: "12. आप वास्तविक धन से कितने समय से ट्रेडिंग कर रहे हैं?",
    options: {
      gt_5y: "5 वर्ष से अधिक",
      "3_5y": "3–5 वर्ष",
      "1_3y": "1–3 वर्ष",
      "6_12m": "6–12 महीने",
      lt_6m: "6 महीने से कम",
      none: "वास्तविक धन से ट्रेडिंग का कोई अनुभव नहीं",
    },
  },
  q13_fno_understanding: {
    sectionTitle: "अनुभाग 3: ट्रेडिंग अनुभव और ज्ञान",
    question: "13. फ्यूचर्स और ऑप्शंस (F&O) की अपनी समझ को आप कैसे आंकते हैं?",
    options: {
      expert: "विशेषज्ञ; मुझे पर्याप्त व्यावहारिक अनुभव है",
      advanced: "उन्नत; मैं ग्रीक्स, वोलैटिलिटी और पोज़िशन साइज़िंग समझता/समझती हूँ",
      intermediate: "मध्यम; मैं पेऑफ़ और जोखिम समझता/समझती हूँ",
      basic: "बुनियादी; मैं प्रीमियम और एक्सपायरी समझता/समझती हूँ",
      beginner: "शुरुआती; मुझे बुनियादी शिक्षा की आवश्यकता है",
      do_not_trade: "मैं डेरिवेटिव्स में ट्रेड नहीं करता/करती",
    },
  },
  q14_option_loss_knowledge: {
    sectionTitle: "अनुभाग 3: ट्रेडिंग अनुभव और ज्ञान",
    question: "14. एक सामान्य, पूर्णतः भुगतान किए गए ऑप्शन को खरीदकर एक्सपायरी तक रखने पर अधिकतम संभावित नुकसान क्या है?",
    help: "तकनीकी ज्ञान परीक्षण: लॉन्ग ऑप्शन के पेऑफ़ जोखिम की समझ का मूल्यांकन करता है।",
    options: {
      premium_paid: "भुगतान किया गया पूरा प्रीमियम",
      unlimited_losses: "सभी मामलों में असीमित नुकसान",
      only_brokerage: "केवल ब्रोकरेज शुल्क",
      not_sure: "मुझे निश्चित नहीं है",
    },
  },
  q15_leverage_risk_knowledge: {
    sectionTitle: "अनुभाग 3: ट्रेडिंग अनुभव और ज्ञान",
    question: "15. लीवरेज्ड डेरिवेटिव्स में ट्रेडिंग करने का एक प्रमुख जोखिम क्या है?",
    help: "तकनीकी ज्ञान परीक्षण: मार्जिन लीवरेज और गैप जोखिम की समझ का मूल्यांकन करता है।",
    options: {
      rapid_losses: "नुकसान तेज़ी से बढ़ सकता है और निर्धारित जोखिम बजट से अधिक हो सकता है",
      limited_margin: "नुकसान हमेशा शुरुआती मार्जिन तक सीमित रहता है",
      eliminates_volatility: "लीवरेज बाज़ार के उतार-चढ़ाव के प्रभाव को समाप्त कर देता है",
      not_sure: "मुझे निश्चित नहीं है",
    },
  },
  q16_stop_loss_discipline: {
    sectionTitle: "अनुभाग 4: ट्रेडिंग अनुशासन और व्यवहार",
    question: "16. क्या आप ट्रेड में प्रवेश करने से पहले स्टॉप-लॉस या पूर्व-निर्धारित एग्ज़िट प्लान तय करते हैं?",
    options: {
      always: "हमेशा",
      usually: "आमतौर पर",
      sometimes: "कभी-कभी",
      rarely: "शायद ही कभी",
      never: "कभी नहीं",
    },
  },
  q17_borrowed_funds: {
    sectionTitle: "अनुभाग 4: ट्रेडिंग अनुशासन और व्यवहार",
    question: "17. क्या आपने कभी ट्रेडिंग के लिए उधार पैसा लिया है या आवश्यक खर्चों के लिए रखी राशि का उपयोग किया है?",
    help: "वैधानिक पूंजी अखंडता: उधार ली गई पूंजी या व्यक्तिगत ऋण के उपयोग का मूल्यांकन करता है।",
    options: {
      never: "कभी नहीं",
      previously: "पहले किया था, लेकिन अभी नहीं",
      occasionally: "कभी-कभार",
      currently: "वर्तमान में कर रहा/रही हूँ",
    },
  },
  q18_decision_process: {
    sectionTitle: "अनुभाग 4: ट्रेडिंग अनुशासन और व्यवहार",
    question: "18. आप आमतौर पर ट्रेडिंग निर्णय कैसे लेते हैं?",
    options: {
      predefined_strategy: "जोखिम सीमाओं के साथ पूर्व-निर्धारित रणनीति",
      independent_analysis: "स्वतंत्र तकनीकी या मौलिक (फंडामेंटल) विश्लेषण",
      research_reports: "रिसर्च रिपोर्ट या विशेषज्ञ अनुशंसाएँ",
      news_sentiment: "समाचार, सोशल मीडिया या बाज़ार की धारणा",
      tips: "दोस्तों या मैसेजिंग ग्रुप से मिलने वाले टिप्स",
      impulsive: "बाज़ार की चाल देखकर तुरंत आवेगपूर्ण निर्णय",
    },
  },
  q19_expert_conflict: {
    sectionTitle: "अनुभाग 4: ट्रेडिंग अनुशासन और व्यवहार",
    question: "19. यदि किसी विशेषज्ञ की अनुशंसा आपकी व्यक्तिगत जोखिम सीमाओं से टकराती है, तो आप क्या करेंगे?",
    options: {
      follow_limits: "अपनी पूर्व-निर्धारित जोखिम सीमाओं का पालन करूँगा/करूँगी",
      seek_clarification: "निर्णय लेने से पहले स्पष्टीकरण लूँगा/लूँगी",
      trust_expert: "यदि विशेषज्ञ पर भरोसा है तो अनुशंसा का पालन करूँगा/करूँगी",
      increase_exposure: "संभावित रिटर्न आकर्षक लगने पर जोखिम बढ़ाऊँगा/बढ़ाऊँगी",
      not_sure: "निश्चित नहीं",
    },
  },
  q20_conservative_alignment: {
    sectionTitle: "अनुभाग 4: ट्रेडिंग अनुशासन और व्यवहार",
    question: "20. यदि आपकी वित्तीय स्थिति या अनुभव आपकी पसंदीदा ट्रेडिंग गतिविधि का समर्थन नहीं करता, तो क्या आप अधिक सुरक्षित (रूढ़िवादी) सेवा स्वीकार करने को तैयार हैं?",
    options: {
      yes_suitable: "हाँ, मैं अपनी परिस्थितियों के अनुसार उपयुक्त दृष्टिकोण पसंद करूँगा/करूँगी",
      yes_discuss: "हाँ, कारणों पर चर्चा करने के बाद",
      retain_preference: "मैं अपनी मूल पसंद ही बनाए रखना चाहूँगा/चाहूँगी",
      not_sure: "निश्चित नहीं",
    },
  },
};

export interface RiskBandTranslation {
  tierLabel: string;
  summary: string;
  suitability: string[];
  warnings: string;
}

export const HI_RISK_BANDS: Record<"Conservative" | "Moderate" | "Balanced" | "Aggressive", RiskBandTranslation> = {
  Conservative: {
    tierLabel: "संरक्षी (Conservative)",
    summary: "मुख्य उद्देश्य पूंजी की सुरक्षा और पोर्टफोलियो स्थिरता है। न्यूनतम उतार-चढ़ाव सहनशीलता के साथ तरल, गैर-लीवरेज्ड निवेश पर ध्यान केंद्रित किया जाता है।",
    suitability: [
      "लार्ज-कैप कैश डिलीवरी इक्विटी निवेश",
      "तरल इंडेक्स ईटीएफ और डेट-समर्थित परिसंपत्तियाँ",
      "सख्त पूर्व-निर्धारित ट्रेलिंग स्टॉप-लॉस (अधिकतम 2–3% जोखिम)",
      "अनुभव सीमा पूरी होने तक डेरिवेटिव्स से शून्य जोखिम",
    ],
    warnings: "इस जोखिम श्रेणी के लिए डेरिवेटिव्स (फ्यूचर्स व ऑप्शंस) और उच्च-आवृत्ति इंट्राडे ट्रेड अनुमत नहीं हैं।",
  },
  Moderate: {
    tierLabel: "मध्यम (Moderate)",
    summary: "मध्यम अवधि में मुद्रास्फीति से बेहतर स्थिर चक्रवृद्धि के लिए नियंत्रित और सीमित बाज़ार उतार-चढ़ाव स्वीकार करते हैं।",
    suitability: [
      "मिड और लार्ज-कैप इक्विटी में कैश स्विंग ट्रेडिंग",
      "निर्धारित स्टॉप-लॉस के साथ सेक्टर रोटेशन ब्रेकआउट सेटअप",
      "पोज़िशनल मोमेंटम होल्डिंग्स (2–12 सप्ताह)",
      "कम-बीटा मल्टी-एसेट विविधीकरण के माध्यम से हेजिंग",
    ],
    warnings: "तेज़ टाइम-डीके वाले अनहेज्ड ऑप्शंस बाइंग से बचें; प्रति ट्रेड पूंजी आवंटन 5% तक सीमित रखें।",
  },
  Balanced: {
    tierLabel: "संतुलित (Balanced)",
    summary: "सामान्य बाज़ार गिरावट और नियंत्रित मल्टी-एसेट जोखिम के साथ सहज हैं तथा अनुशासित स्टॉप-लॉस पालन प्रदर्शित करते हैं।",
    suitability: [
      "इक्विटी और दिशात्मक इंडेक्स डेरिवेटिव रणनीतियाँ",
      "अनुशासित रिस्क-टू-रिवॉर्ड अनुपात मॉडल (1:2.5+)",
      "सीमित जोखिम स्प्रेड के साथ पोज़िशनल स्टॉक ऑप्शंस",
      "निर्धारित हानि बजट के भीतर इंट्राडे मोमेंटम ब्रेकआउट",
    ],
    warnings: "किसी भी ट्रेड में पोज़िशन का आकार घोषित ट्रेडिंग पूंजी के 3–5% से अधिक नहीं होना चाहिए।",
  },
  Aggressive: {
    tierLabel: "आक्रामक (Aggressive)",
    summary: "उच्च वित्तीय क्षमता, ऑप्शंस पेऑफ़ की सत्यापित समझ और सक्रिय अनुशासन वाले अनुभवी बाज़ार प्रतिभागी।",
    suitability: [
      "सक्रिय इंडेक्स ऑप्शंस और हाई-बीटा स्टॉक डेरिवेटिव्स",
      "इंट्राडे मोमेंटम ब्रेकआउट और MCX कमोडिटी सेटअप",
      "डायनामिक हेजिंग और वोलैटिलिटी विस्तार मॉडल",
      "पोज़िशनल मल्टी-लेग डेरिवेटिव स्प्रेड",
    ],
    warnings: "उच्च वोलैटिलिटी रणनीतियों में तेज़ गिरावट की संभावना रहती है। स्टॉप-लॉस का अनिवार्य पालन आवश्यक है।",
  },
};

export const RPM_UI_COPY: Record<
  RpmLang,
  {
    languageLabel: string;
    step1Title: string;
    step1Badge: string;
    fullNameLabel: string;
    fullNamePlaceholder: string;
    mobileLabel: string;
    mobilePlaceholder: string;
    emailLabel: string;
    emailPlaceholder: string;
    cityLabel: string;
    cityPlaceholder: string;
    capitalLabel: string;
    capitalOptions: { value: string; label: string }[];
    whatsappConsent: string;
    proceedBtn: string;
    defaultConsent: string;
    errNameRequired: string;
    errMobileInvalid: string;
    errEmailInvalid: string;
    errAnswerRequired: string;
    errConsentMissing: string;
    questionOf: (current: number, total: number) => string;
    percentComplete: (pct: number) => string;
    liveScore: string;
    tier: string;
    criticalBadge: string;
    backToContact: string;
    previous: string;
    reviewAnswers: string;
    nextQuestion: string;
    quickNavigate: string;
    step3Title: string;
    confirmProfile: string;
    computedTier: string;
    criticalFlagsTitle: string;
    notAnswered: string;
    edit: string;
    backToQuestions: string;
    submitting: string;
    submitAssessment: string;
    auditRefPrefix: string;
    riskClassification: string;
    assessedFor: string;
    suitabilityScore: string;
    financialCapacity: string;
    riskTolerance: string;
    marketKnowledge: string;
    tradingDiscipline: string;
    specialFlagsDetected: string;
    profileAnalysis: string;
    permissibleStrategies: string;
    statutoryGuidelines: string;
    certificateSentTitle: string;
    certificateSentDesc: (email: string) => string;
    certificateNoEmailDesc: string;
    resendEmail: string;
    sending: string;
    pdfTitle: string;
    pdfDesc: string;
    downloadPdf: string;
    discussWhatsApp: string;
    retakeAssessment: string;
  }
> = {
  en: {
    languageLabel: "Language",
    step1Title: "Step 1 of 3: Investor Information",
    step1Badge: "SEBI Suitability Mandatory Record",
    fullNameLabel: "Full Name (as per PAN / Demat)",
    fullNamePlaceholder: "e.g. Ramesh Kumar",
    mobileLabel: "10-digit Mobile Number",
    mobilePlaceholder: "98765 43210",
    emailLabel: "Email Address (for Suitability Certificate)",
    emailPlaceholder: "ramesh@example.com",
    cityLabel: "Residential City & State",
    cityPlaceholder: "e.g. Pune, Maharashtra",
    capitalLabel: "Proposed Trading Capital Allocation",
    capitalOptions: [
      { value: "", label: "Prefer to discuss with advisor" },
      { value: "under_1l", label: "Under ₹1 Lakh" },
      { value: "1l_5l", label: "₹1 Lakh to ₹5 Lakhs" },
      { value: "5l_25l", label: "₹5 Lakhs to ₹25 Lakhs (HNI Tier)" },
      { value: "above_25l", label: "Above ₹25 Lakhs (Ultra HNI Bespoke)" },
    ],
    whatsappConsent: "Receive your audited suitability certificate and research alerts via WhatsApp.",
    proceedBtn: "Proceed to 20 Suitability Questions",
    defaultConsent:
      "By continuing, you agree that Expert Stocks Consultancy may securely record and evaluate your responses in compliance with SEBI (Research Analysts) Regulations, 2014.",
    errNameRequired: "Please enter your full name.",
    errMobileInvalid: "Please enter a valid 10-digit Indian mobile number.",
    errEmailInvalid: "Please enter a valid email address.",
    errAnswerRequired: "Please select an option before continuing.",
    errConsentMissing: "Consent configuration is loading. Please try again shortly.",
    questionOf: (current, total) => `Question ${current} of ${total}`,
    percentComplete: (pct) => `${pct}% Complete`,
    liveScore: "Live Score",
    tier: "Tier",
    criticalBadge: "Critical SEBI Suitability Check",
    backToContact: "Back to Contact",
    previous: "Previous",
    reviewAnswers: "Review Answers",
    nextQuestion: "Next Question",
    quickNavigate: "Quick Navigate:",
    step3Title: "Step 3 of 3: Review Answers & Verify Suitability",
    confirmProfile: "Confirm Your Suitability Profile",
    computedTier: "Computed Tier:",
    criticalFlagsTitle: "Suitability Flags for Compliance Attention (Questions 8, 14, 15, 17)",
    notAnswered: "Not answered",
    edit: "Edit",
    backToQuestions: "Back to Questions",
    submitting: "Submitting to Compliance...",
    submitAssessment: "Confirm & Submit Assessment",
    auditRefPrefix: "SEBI SUITABILITY AUDIT • REF:",
    riskClassification: "Your Risk Classification:",
    assessedFor: "Suitability Assessed for:",
    suitabilityScore: "Suitability Score",
    financialCapacity: "Financial Capacity",
    riskTolerance: "Risk Tolerance",
    marketKnowledge: "Market Knowledge",
    tradingDiscipline: "Trading Discipline",
    specialFlagsDetected: "Special Suitability Review Flags Detected",
    profileAnalysis: "Profile Analysis",
    permissibleStrategies: "Permissible Research & Advisory Strategies:",
    statutoryGuidelines: "Statutory Advisory Guidelines",
    certificateSentTitle: "Certificate Sent from info@expertstocks.in",
    certificateSentDesc: (email) => `Dispatched automatically to ${email}. Please inspect your inbox or spam.`,
    certificateNoEmailDesc: "Provide an email during consultation or retake to receive digital copies.",
    resendEmail: "Resend Email",
    sending: "Sending...",
    pdfTitle: "Official SEBI Suitability Certificate",
    pdfDesc: "A4 formatted with letterhead, score breakdown, and compliance seal.",
    downloadPdf: "Download Official PDF Certificate",
    discussWhatsApp: "Discuss Results on WhatsApp",
    retakeAssessment: "Retake Assessment",
  },
  hi: {
    languageLabel: "भाषा / Language",
    step1Title: "चरण 1 / 3: निवेशक जानकारी",
    step1Badge: "SEBI उपयुक्तता अनिवार्य रिकॉर्ड",
    fullNameLabel: "पूरा नाम (PAN / Demat के अनुसार)",
    fullNamePlaceholder: "उदा. रमेश कुमार",
    mobileLabel: "10-अंकीय मोबाइल नंबर",
    mobilePlaceholder: "98765 43210",
    emailLabel: "ईमेल पता (उपयुक्तता प्रमाणपत्र के लिए)",
    emailPlaceholder: "ramesh@example.com",
    cityLabel: "निवास शहर और राज्य",
    cityPlaceholder: "उदा. पुणे, महाराष्ट्र",
    capitalLabel: "प्रस्तावित ट्रेडिंग पूंजी आवंटन",
    capitalOptions: [
      { value: "", label: "सलाहकार से चर्चा करना पसंद करूँगा/करूँगी" },
      { value: "under_1l", label: "₹1 लाख से कम" },
      { value: "1l_5l", label: "₹1 लाख से ₹5 लाख" },
      { value: "5l_25l", label: "₹5 लाख से ₹25 लाख (HNI श्रेणी)" },
      { value: "above_25l", label: "₹25 लाख से अधिक (Ultra HNI)" },
    ],
    whatsappConsent: "WhatsApp के माध्यम से अपना उपयुक्तता प्रमाणपत्र और रिसर्च अलर्ट प्राप्त करें।",
    proceedBtn: "20 उपयुक्तता प्रश्नों पर आगे बढ़ें",
    defaultConsent:
      "आगे बढ़कर, आप सहमत हैं कि Expert Stocks Consultancy SEBI (Research Analysts) Regulations, 2014 के अनुपालन में आपकी प्रतिक्रियाओं को सुरक्षित रूप से रिकॉर्ड और मूल्यांकित कर सकता है।",
    errNameRequired: "कृपया अपना पूरा नाम दर्ज करें।",
    errMobileInvalid: "कृपया एक मान्य 10-अंकीय भारतीय मोबाइल नंबर दर्ज करें।",
    errEmailInvalid: "कृपया एक मान्य ईमेल पता दर्ज करें।",
    errAnswerRequired: "कृपया आगे बढ़ने से पहले एक विकल्प चुनें।",
    errConsentMissing: "सहमति कॉन्फ़िगरेशन लोड हो रहा है। कृपया कुछ क्षण बाद पुनः प्रयास करें।",
    questionOf: (current, total) => `प्रश्न ${current} / ${total}`,
    percentComplete: (pct) => `${pct}% पूर्ण`,
    liveScore: "लाइव स्कोर",
    tier: "श्रेणी",
    criticalBadge: "महत्वपूर्ण SEBI उपयुक्तता जांच",
    backToContact: "संपर्क विवरण पर वापस",
    previous: "पिछला",
    reviewAnswers: "उत्तरों की समीक्षा करें",
    nextQuestion: "अगला प्रश्न",
    quickNavigate: "त्वरित नेविगेशन:",
    step3Title: "चरण 3 / 3: उत्तरों की समीक्षा और उपयुक्तता सत्यापन",
    confirmProfile: "अपनी उपयुक्तता प्रोफ़ाइल की पुष्टि करें",
    computedTier: "गणित श्रेणी:",
    criticalFlagsTitle: "अनुपालन ध्यान देने योग्य उपयुक्तता संकेत (प्रश्न 8, 14, 15, 17)",
    notAnswered: "उत्तर नहीं दिया गया",
    edit: "बदलें",
    backToQuestions: "प्रश्नों पर वापस जाएँ",
    submitting: "अनुपालन को सबमिट किया जा रहा है...",
    submitAssessment: "पुष्टि करें और मूल्यांकन सबमिट करें",
    auditRefPrefix: "SEBI उपयुक्तता ऑडिट • संदर्भ:",
    riskClassification: "आपका जोखिम वर्गीकरण:",
    assessedFor: "उपयुक्तता मूल्यांकन:",
    suitabilityScore: "उपयुक्तता स्कोर",
    financialCapacity: "वित्तीय क्षमता",
    riskTolerance: "जोखिम सहनशीलता",
    marketKnowledge: "बाज़ार ज्ञान",
    tradingDiscipline: "ट्रेडिंग अनुशासन",
    specialFlagsDetected: "विशेष उपयुक्तता समीक्षा संकेत पाए गए",
    profileAnalysis: "प्रोफ़ाइल विश्लेषण",
    permissibleStrategies: "अनुमत रिसर्च और सलाहकार रणनीतियाँ:",
    statutoryGuidelines: "वैधानिक सलाहकार दिशानिर्देश",
    certificateSentTitle: "info@expertstocks.in से प्रमाणपत्र भेजा गया",
    certificateSentDesc: (email) => `${email} पर भेजा गया। कृपया अपना इनबॉक्स या स्पैम फ़ोल्डर जांचें।`,
    certificateNoEmailDesc: "डिजिटल प्रतियाँ प्राप्त करने के लिए परामर्श के दौरान ईमेल प्रदान करें।",
    resendEmail: "ईमेल पुनः भेजें",
    sending: "भेजा जा रहा है...",
    pdfTitle: "आधिकारिक SEBI उपयुक्तता प्रमाणपत्र",
    pdfDesc: "लेटरहेड, स्कोर विवरण और अनुपालन मुहर के साथ A4 प्रारूप।",
    downloadPdf: "आधिकारिक PDF प्रमाणपत्र डाउनलोड करें",
    discussWhatsApp: "WhatsApp पर परिणाम पर चर्चा करें",
    retakeAssessment: "मूल्यांकन पुनः करें",
  },
};
