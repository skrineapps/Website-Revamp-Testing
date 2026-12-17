/* =========================================================
   SKRINE — Legal directory testimonials (Dec 2026 compilation:
   "Legal Directories Testimonials - Firm, Practice Area, Partners")
   - firm:      about the firm as a whole
   - practices: by practice area / sector page slug (practice-area-v2.html?area=<slug>)
   - people:    by profile slug (profile.html?p=<slug>)
   Each quote: { quote, source }. Where the compilation gives no year, none is shown.
   Practice areas / sectors / profiles listed here use these quotes instead of their
   older ones (profiles-data.js keeps the older quotes; they are no longer shown).
   On WordPress these are the Client quotes / Accolades fields (Skrine → Import → Testimonials).
   ========================================================= */
(function () {
  var C27 = "Chambers Asia-Pacific 2027", C25 = "Chambers Asia-Pacific 2025", C = "Chambers Asia-Pacific",
      L26 = "Legal 500 Asia Pacific 2026", L25 = "Legal 500 Asia Pacific 2025", L = "Legal 500 Asia Pacific",
      B26 = "Benchmark Litigation Asia-Pacific 2026", B19 = "Benchmark Litigation Asia-Pacific 2019",
      AL = "asialaw", IF = "IFLR1000";
  function q(source, list, area) {
    return list.map(function (t) { return { quote: t, source: area ? source + " · " + area : source }; });
  }

  /* ---------- practice areas (shared lists first) ---------- */
  var BANKING = q(C27, [
    "Skrine has solid knowledge in Islamic banking and the ability to advise on the legality and enforceability.",
    "Skrine consistently provide well-reasoned, commercially-grounded opinions that go beyond technical legal analysis, with clear strategic direction on how best to protect and maximise our position.",
    "Skrine has technical knowledge and a decisive approach, maximising recoveries for the client."
  ]);
  var COMMERCIAL_LIT = q(B26, [
    "Understand commercial implications and provide appropriate advisory.",
    "Professional and efficient and supported us to secure a favourable decision."
  ], "Commercial and Transactions");
  var COMPETITION = q(C27, [
    "They are good at providing clarity in complex scenarios and able to provide insights from industry beyond just the legal requirements.",
    "The department has a good understanding of legal and regulatory issues and is able to provide practical advice that takes into account operational considerations."
  ]).concat(q(L, [
    "Strong knowledge in competition law. Very responsive to clients' needs. Looks for remedies.",
    "Always available for consultation."
  ]));
  var CONSTRUCTION = q(C27, [
    "Skrine are experts in their specialist fields, and they have an understanding of local practices and culture. They provide prompt feedback and demonstrate a highly professional and friendly approach.",
    "They combine strong technical expertise with a pragmatic and strategic approach, offering well-balanced advice on both the strengths and potential vulnerabilities of a case."
  ], "Construction").concat(q(B26, [
    "Skrine demonstrated exceptional proficiency in resolving a complex contractual dispute with the developer. They showcased a comprehensive understanding of intricate technical aspects in construction while navigating through the complexities of contractual law, especially concerning PAM contracts. Their adeptness at applying the most recent and pertinent legal cases proved instrumental in effectively addressing and resolving the nuanced issues presented, highlighting their expertise in handling such challenging construction-related disputes."
  ], "Construction"));
  var CORPORATE = q(C27, [
    "Skrine consistently demonstrates the ability to handle complex and sophisticated transactions. Their deep bench allows them to assemble specialist teams across practice areas when a matter demands it.",
    "Their responsiveness and flexibility in accommodating the client’s requests, and their handling of slightly complex issues were excellent.",
    "They are a top firm and can handle a variety of complex and sophisticated matters."
  ], "Corporate/M&A").concat(q(L26, [
    "What sets this practice apart is its ability to maintain high standards while embracing change. Their reputation for dependable service is well-earned.",
    "Standout individuals combine technical skill with a genuine interest in client success. Their approach is both respectful and results driven.",
    "Responsive and top in class advice."
  ]));
  var DISPUTES = q(C27, [
    "Skrine distinguishes itself through its strong litigation and dispute resolution expertise, practical commercial judgement and responsiveness. Their advice is clear, strategic, and business-oriented, with a good balance between legal merits, cost, timing, enforcement prospects and settlement considerations.",
    "The partners and the team stand out for their depth of knowledge and experience. Their legal strategy, structured arguments and clear advocacy distinguish them from others.",
    "Skrine is very proactive, responsive and creative in its approach to very tricky disputes. They are very polished, professional and very good, including at the associate level."
  ], "Dispute Resolution").concat(q(L26, [
    "Skrine has been our long-term legal service provider. Under Claudia's leadership, the Skrine team has given us the necessary legal support we need.",
    "Skrine is able to map out an advanced strategy as a prelude to moderate the expectation of a Dispute resolution as practice",
    "The team is fast, professional and reliable. They are known for exceptional responsiveness and accuracy. The team consistently exceeds expectations.",
    "Skrine has the strength and depth encompassing many aspects of legal matters, including construction law. My company has engaged Skrine for several disputes related to construction matters, some concluding in litigation at the highest court level in Malaysia. At all times, Skrine has been consistent in their performance, giving clients a high level of confidence regardless of the complexity of the issues in hand",
    "I am extremely impressed by their pragmatic approach, practical advice and support throughout the engagement"
  ], "Dispute Resolution"));
  var EMPLOYMENT = q(C27, [
    "Skrine is our go-to firm for employment and litigation matters. They take the time to understand our business objectives and work closely with us to develop legal strategies that align with those objectives.",
    "Skrine stands out for its ability to rapidly grasp the key issues in complex disputes and translate them into clear and effective legal strategies.",
    "Skrine has advised across the full spectrum of employment matters and has shown a unique capability to move seamlessly between litigation and advisory work."
  ], "Employment & Industrial Relations").concat(q(L, [
    "Skrine’s Labour and Employment team is highly responsive, strategic, and commercially minded. They handle complex and sensitive employment matters—especially those involving public sector or regulatory considerations—with clarity and confidence. Their advice is practical, timely, and consistently aligned with both legal and organisational priorities.",
    "A one-stop shop for anything that may come up within the traditional labour practice and adjacent—or even far away from it.",
    "Skrine's labour and employment practice is top in their industry. We experienced being supported by a good composition of partners and associates with significant experience and expertise. Coupled with experience and expertise, the Skrine team understands our considerations and always provides pragmatic and good advice.",
    "We are very well supported on our cases and inquiries. They understand our business landscape, our considerations and provide relevant and winning solutions."
  ], "Labour and Employment"));
  var GOVERNMENT = q(B26, [
    "The engagement partner listens, is empathetic and able to provide hands-on, practical advice.",
    "The excellent level of client communication and support provided is highly regarded. Skrine has been generally responsive, pricing is competitive, but I appreciate the reliability.",
    "They provide solutions which are both practicable and commercially relevant"
  ], "Government and Regulatory");
  var IP = q(C27, [
    "The team exhibits very strong communication and risk mitigation skills.",
    "The team at Skrine has a varied and experienced skillset and knowledge, making it cross-functional to service a business in multiple areas.",
    "Skrine provides strong professional knowledge, technical expertise and can field a team of experienced and commercially-minded lawyers."
  ], "Intellectual Property");
  var INSURANCE = q(B26, [
    "Skrine excels in various aspects of their legal services. One of their standout strengths is their team of highly capable and dedicated lawyers, led by Ms. Loo Peh Fern and Ms. Claudia Cheah. Their expertise and professionalism are truly commendable. They have remarkable levels of skill and knowledge, consistently delivering great legal defence services. They are committed to client satisfaction and usually go above and beyond to ensure that we are well-informed and involved throughout the legal process. Their clear and timely communication helps to alleviate any concerns and instils our confidence in them."
  ], "Insurance");
  var PRODUCT = q(B26, [
    "Skrine is able to draft pleadings internally, the principal lawyer involved also considers the wider picture and is good at considering issues of strategy. I have also had the opportunity to witness the principal lawyer advocating at a court hearing (remotely) and this was impressive and successful in achieving a strike out."
  ], "Product Liability and Recall");
  var PROJECTS = q(C27, [
    "Skrine has always been able to address our issues thoroughly. They always provide solutions which are practical to our business. Professional and knowledgeable in their areas of expertise.",
    "Skrine were great on all fronts. They were excellent technicians and demonstrated legal expertise.",
    "The team’s responsiveness and client service are major differentiators. They are reliable, accessible and able to turn around high-quality advice within demanding timelines."
  ], "Projects, Infrastructure & Energy").concat(q(L, [
    "The team has strong local knowledge of the energy industry and the commercial norms of the energy market. They are timely, easy to deal with and very commercial."
  ], "Projects and Energy"));
  var REAL_ESTATE = q(C, [
    "Skrine provided valuable legal support throughout the engagement and demonstrated strong technical expertise.",
    "Skrine is noted for its strong commercial understanding of the Malaysian property market, coupled with sound technical advice and practical solutions."
  ], "Real Estate").concat(q(B26, [
    "Dedicated and reliable lawyers with good advocacy skills."
  ], "Real Estate"));
  var RE_CONSTRUCTION = q(L, [
    "What truly sets the individuals I’ve worked with apart is their rare combination of deep legal expertise, commercial awareness, and genuine client commitment. They don’t just deliver legal answers—they take ownership of the problem and think strategically.",
    "Our management hired Skrine after we did not get a good satisfactory answer from our previously hired lawyers. The Skrine team did a very good job! Now my company will transfer a few more new cases to them.",
    "What makes this practice unique is its deeply integrated, business-first approach.",
    "Unlike many firms that offer a standard legal opinion, this team takes the time to thoroughly understand the client's business model, strategic priorities, and risk appetite."
  ], "Real Estate and Construction");
  var SHIPPING = q(C27, [
    "The Skrine team clearly has an in-depth understanding of shipping law and all the other legal nuances, including conflict of laws issues, that are relevant in that space. They were able to advise on complex issues in a short space of time and were particularly responsive to the urgency of the relevant issues."
  ], "Shipping").concat(q(L26, [
    "The team is fast, professional and reliable. They are true professionals in shipping. They are known for exceptional responsiveness and accuracy. The team consistently exceeds expectations.",
    "A holistic shipping practice.",
    "Skrine has the unique distinction of being one of the largest firms in Malaysia with a shipping practice. The firm has a user-friendly set up and is led by very outstanding individuals."
  ], "Shipping"));
  // var TAX = q(L26, [
  //   "The individuals I work with at this legal practice truly stand out due to their exceptional dedication, expertise, and client-focused approach.",
  //   "Skrine offers a capable multi-disciplinary team with experience across a broad client base, including large corporates from various sectors. This exposure provides the firm with a solid grasp of industry-specific challenges and commercial considerations."
  // ], "Tax");
  // (Dec 2026) Tax and Revenue: the advisory side and the disputes side each have their own quotes
  var TAX = q(L26, [
    "The individuals I work with at this legal practice truly stand out due to their exceptional dedication, expertise, and client-focused approach.",
    "Skrine offers a capable multidisciplinary team with experience across a broad client base, including large corporates from various sectors. This exposure provides the firm with a solid grasp of industry-specific challenges and commercial considerations."
  ], "Tax");
  // (Dec 2026) Maritime and Shipping Disputes: its own quotes, from the (11) write-up
  var SHIPPING_DISPUTES = q(C27, [
    "The Skrine team clearly has an in-depth understanding of shipping law and all the other legal nuances, including conflict of laws issues, that are relevant in that space. They were able to advise on complex issues in a short space of time and were particularly responsive to the urgency of the relevant issues."
  ], "Shipping").concat(q(L26, [
    "The team is fast, professional and reliable. They are true professionals in shipping. They are known for exceptional responsiveness and accuracy. The team consistently exceeds expectations.",
    "A holistic shipping practice."
  ], "Shipping"));
  var TAX_DISPUTES = q(L26, [
    "I have particularly valued the efficiency and professionalism of Preetha Pillai. Her ability to navigate complex legal issues with ease and provide clear, actionable advice has been invaluable. Preetha’s strategic thinking, attention-to-detail, and thorough understanding of the law make her an outstanding lawyer.",
    "We work closely with Vijay Raj who has notable expertise in land assessment tax matters, particularly in navigating local authority cases. He is accessible and responsive, and consistently translates legal complexities into clear, actionable guidance. His professionalism and client-focused approach make him a standout partner."
  ], "Tax");
  var TMT = q(C27, [
    "Skrine stands out for its strong expertise in data protection and its practical understanding of Malaysia’s regulatory requirements. Skrine has a strong and capable team with good depth of expertise, particularly in data protection and contractual matters.",
    "Skrine are market leaders in data protection and cybersecurity work in Malaysia. They have the resources, insights, experience and commercial approach to provide the highest quality advice, in a user-friendly way, for the most complex data and cyber matters."
  ], "TMT").concat(q(L26, [
    "Skrine's TMT and DP teams are top-notch. They are responsive, commercial and very reliable, both in terms of turnaround time and advice sought.",
    "Skrine are highly respected and well known for a number of their practice areas, particularly TMT.",
    "Jillian Chia and Charmayne Ong are excellent, true experts, and provide timely, commercial and clear advice."
  ], "TMT"));

  var practices = {
    "banking-and-finance": BANKING,
    "competition-and-antitrust": COMPETITION,
    "construction-engineering-projects-and-infrastructure": CONSTRUCTION.concat(RE_CONSTRUCTION, PROJECTS),
    "corporate-and-commercial": CORPORATE,
    "mergers-and-acquisitions": CORPORATE,
    // Dispute Resolution, and every disputes page under it (Benchmark's litigation categories too)
    "dispute-resolution": DISPUTES.concat(COMMERCIAL_LIT, PRODUCT),
    "arbitration-and-alternative-dispute-resolution": DISPUTES,
    "employment": EMPLOYMENT,
    "regulatory-compliance-and-white-collar-defence": GOVERNMENT,
    "constitutional-and-administrative-law": GOVERNMENT,
    "intellectual-property": IP,
    "insurance-and-reinsurance": INSURANCE,
    "oil-gas-and-energy": PROJECTS,
    "real-estate": REAL_ESTATE.concat(RE_CONSTRUCTION),
    "tax-and-revenue": TAX,
    "tax-and-revenue-disputes": TAX_DISPUTES,
    // (Dec 2026) Restructuring and Insolvency (advisory): its quotes are still to come, so none for now
    "restructuring-and-insolvency": [],
    "technology-media-and-telecommunications-tmt": TMT,
    "privacy-and-data-protection": TMT,
    // sectors
    "maritime-and-shipping": SHIPPING,
    "maritime-and-shipping-disputes": SHIPPING_DISPUTES
  };
  // on a practice / sector page the band shows the directory only (its year is dropped there too)
  Object.keys(practices).forEach(function (k) {
    practices[k] = practices[k].map(function (x) { return { quote: x.quote, source: x.source.replace(/\s+·.*$/, "") }; });
  });

  /* ---------- the firm ---------- */
  var firm = q(L, [
    "Compared to other legal firms, this one stands out for its client-focused approach and creative solutions. While other firms might offer similar services, this team is different because they communicate well and value diversity and inclusion",
    "Standout individuals combine technical skill with a genuine interest in client success. Their approach is both respectful and results driven.",
    "Skrine offers a capable multi-disciplinary team with experience across a broad client base, including large corporates from various sectors. This exposure provides the firm with a solid grasp of industry-specific challenges and commercial considerations.",
    "We are well supported on our cases and inquiries. They understand our business landscape, our considerations and provide relevant and winning solutions.",
    "Knowledgeable and able to offer insights and ability to look around corners with the issues beforehand."
  ]).concat(q(C, [
    "We go to the firm for its deep understanding of the law, as well as its pragmatism.",
    "We can always rely on Skrine to help meet our deadlines, which are often demanding.",
    "Skrine is very informative and provides a fast turn-around."
  ]), q(AL, [
    "Skrine is agile, efficient in execution and well-structured in its litigation team, including support staff, which allows them to deliver under tight timelines – which is crucial in high-stakes cases where time is of the essence."
  ]), q(IF, [
    "Skrine has a wide range of expertise from insolvency, commercial litigation, conveyancing, corporate, maritime, employment etc. The partners are well regarded, very experienced in their respective fields and very practical in their approach. Fast response and approachable."
  ]), q(B19, [
    "We received good advice, and the law firm was able to work towards a favourable settlement. The lawyers stood firm on the terms of the settlement and achieved what was desired.",
    "Excellent legal services and client friendly.",
    "Excellent legal advisory rendered, culminating in successful proceedings for the company."
  ]));

  /* ---------- lawyers (only those the compilation has quotes for) ---------- */
  var people = {
    "to-puan-janet-looi": q(C27, ["Janet is our go-to lawyer for M&A in Malaysia. she is responsive and reliable."], "Corporate/M&A"),
    "charmayne-ong-poh-yin": q(C27, ["Charmayne is a leader in the TMT sector in Malaysia and manages the team well."], "TMT")
      .concat(q(L26, ["Charmayne Ong has a wealth of industry knowledge and insight spanning decades - this makes her ideal for getting a quick view on directions of laws and policies in Malaysia."], "TMT"),
              q(L25, ["Charmayne Ong is solid in all things commercial."])),
    "ivan-loo": q(C27, ["Ivan Loo is very responsive.", "Ivan is exceptional in his legal knowledge and strategic manoeuvre."], "Construction"),
    "ashok-kumar-mahadev-ranai": q(C27, ["Ashok is a great lawyer who can handle novel issues of law. He is ever ready to argue complex matters in court.", "He is an experienced and talented lawyer."], "Construction"),
    "selvamalar-alagaratnam": q(C27, [
        "She is knowledgeable and experienced.",
        "She has a very good understanding of HR legal matters and regulations in Malaysia.",
        "Selva leads the practice and she is very good at what she does. She is a market leader in this regard and for good reason."
      ], "Employment & Industrial Relations")
      .concat(q(L26, ["Selvamalar Alagaratnam rocks; her answers come promptly after questions are raised, and she is always pragmatic, circumspect, and thoughtful. She also has a wonderful sense of humour."], "Labour and Employment")),
    "preetha-pillai": q(C27, [
        "What distinguishes Preetha is her responsiveness, sound judgment and ability to deliver tailored solutions that balance legal and commercial objectives.",
        "Preetha is a pleasure to deal with. She is super hard-working and very responsive. She also sees the future very well, which is perhaps the greatest attribute of any litigator."
      ], "Dispute Resolution")
      .concat(q(L26, ["I have particularly valued the efficiency and professionalism of Preetha Pillai. Her ability to navigate complex legal issues with ease and provide clear, actionable advice has been invaluable. Preetha's strategic thinking, attention-to-detail, and thorough understanding of the law make her an outstanding lawyer."], "Tax")),
    "claudia-cheah-pek-yee": q(L25, ["She always makes herself available to have important discussion despite her very busy schedule. She is always very logical in her approach and offers sound advice to clients."]),
    "loo-peh-fern": q(B26, ["Peh Fern is very knowledgeable and insightful, always able to break complicated things down and make it simple to understand. Having witnessed her at work in court, she is truly an excellent advocate and litigator with the ability to present compelling arguments and effectively navigating the legal system."]),
    "vijay-raj": q(L26, ["We work closely with Vijay Raj who has notable expertise in land assessment tax matters, particularly in navigating local authority cases. He is accessible and responsive, and consistently translates legal complexities into clear, actionable guidance. His professionalism and client-focused approach make him a standout partner."], "Tax"),
    "kuek-pei-yee": q(C27, ["Pei Yee Kuek exhibits a high level of professionalism.", "Pei Yee is an excellent attorney."], "Intellectual Property"),
    "richard-khoo-boo-hin": q(C27, [
        "Richard has a strong combination of technical expertise and commercial judgement. He is able to provide clear and practical advice on complex issues and is particularly effective at identifying the key points that matter for decision-making.",
        "Richard Khoo Boo Hin is very experienced on the entire eco-system of the matter and possesses acute industrial insight."
      ], "Construction")
      .concat(q(L26, ["Richard Khoo stands out for his strategic clarity."], "Real Estate and Construction")),
    "fariz-abdul-aziz": q(C27, [
        "Fariz Abdul Aziz is very astute, with a sharp understanding and awareness of legal and business needs.",
        "Fariz Abdul Aziz distinguishes himself through strong commercial judgement and a practical understanding of transaction dynamics. Compared with peers at other firms, he is practical, strategic and solution-oriented."
      ], "Projects, Infrastructure & Energy")
      .concat(q(C27, [
        "Fariz is a solid lawyer with good experience.",
        "Fariz is a reliable and capable corporate/M&A lawyer who provides a consistently high standard of service."
      ], "Corporate/M&A")),
    "jillian-chia-yan-ping": q(C27, [
        "Jillian consistently demonstrates a high level of technical sophistication in analysing complex legal and regulatory issues while providing advice that was practical, well-reasoned and aligned with our policy objectives.",
        "Her advice is clear, practical and laid out well for in-house usage. She has deep technical expertise in data protection law and a strong understanding of regulatory trends."
      ], "TMT")
      .concat(q(L25,["The individual I have worked with has the element of speed and accuracy in her advice which is essential for the clients to act on immediately. I can single out Jilian Chia who consistently displays these attributes."])),
    "sharon-chong-tze-ying": q(C27, [
        "Sharon is my go-to for all Malaysian matters. She is super responsive and not afraid to get her sleeves dirty and grapple with documents.",
        "Sharon Chong is an excellent disputes lawyer and a trusted adviser. She brings strong litigation experience, sound strategic judgment and a very practical understanding of commercial disputes.",
        "Sharon is very detailed and also very pragmatic. I can trust her. She offers good advice and takes all the circumstances into consideration."
      ], "Dispute Resolution"),
    "sheba-gumis": q(C27, [
        "I was happy with Sheba's service; she is responsive and very easy to communicate with.",
        "She is very hands-on and gives great practical advice.",
        "Sheba and her team provided timely and reliable support and contributed massively to the success of the transaction."
      ], "Corporate/M&A")
      .concat(q(L26, ["Sheba Gumis were consistently proactive, quick in identifying potential tax risks before they arose and recommended practical strategies to mitigate risks. Their foresight has helped us avoid issues and maintain regulatory compliance."])),
    "foo-siew-li": q(C25, ["I have the privilege to liaise with Foo Siew Li. She has a pleasant personality, and speaks without complex technical jargon."]),
    "tan-shi-wen": q(C27, [
        "Shi Wen demonstrated a good understanding of the legal and regulatory issues involved and provided clear, practical guidance throughout the matter.",
        "She is experienced in competition law and knows the authority quite well. She gives spot-on and practical advice."
      ], "Competition/Antitrust")
      .concat(q(L26, ["Tan Shi Wen is very attentive and very practical when it comes to giving legal advice."], "Competition/Antitrust")),
    "lee-ai-hsian": q(C25, ["She is an excellent partner and resource to us"], "Banking & Finance"),
    "loshini-ramarmuty": q(C27, [
        "Loshini is highly accommodating, responsive and professional and therefore makes a reliable adviser to the company.",
        "She is very sharp, no nonsense and gets things done."
      ], "Construction")
      .concat(q(B26, ["She provides commercially savvy advice and excels in drafting documents."])),
    "natalie-lim-yen-kuan": q(C27, [
        "Natalie Lim has deep knowledge of personal data laws, paired with a distinctly solution-driven approach.",
        "Natalie is sharp and responsive."
      ], "TMT")
      .concat(q(L, ["Natalie Lim is very thorough and meticulous in her approach of advising clients, especially in the fields of telecoms and data privacy. Jillian Chia is very experienced in data privacy laws and consistently gives sound and practical advice."], "TMT")),
    "jesy-ooi": q(C27, [
        "Jesy has excellent commercial awareness and is very supportive of the company. She handles matters well and helps meet our objectives with strategies that work for us.",
        "Jesy is responsive and reliable, with solid technical grounding and good commercial awareness."
      ], "Real Estate")
      .concat(q(B26, ["Outstanding legal knowledge and in-depth understanding of commercial transactions.", "Excellent response time and clear communication."])),
    "joshua-teoh-beni-chris": q(B26, ["Knowledgeable and good advocacy skills.", "Joshua is very responsive and follows up very closely on litigation files."]),
    "sara-lau": q(C27, [
        "Sara has a rare ability to distil complex legal issues into practical business advice that is understandable and actionable for HR and business leaders.",
        "Sara consistently provides practical and commercially-minded employment law advice. Her support on sensitive employee matters and workplace investigations has been invaluable.",
        "Sara Lau is adept at navigating even the most complex employment issues, bringing sharp discernment to problems that require careful judgement rather than off-the-shelf answers."
      ], "Employment & Industrial Relations"),
    "melissa-long": q(C27, [
        "Melissa has a deep understanding of the law, which is matched with her high business acumen and ability to highlight the legal issues at hand against current topics.",
        "Melissa Long demonstrates a consistently strong grasp of intellectual property matters, particularly in handling complex and cross-border issues with clarity and precision."
      ], "Intellectual Property"),
    "manshan-singh": q(B26, ["He demonstrates good insight and effectively communicates his ideas."]),
    "tan-wei-xian": q(C27, [
        "She is a very commercial and accessible M&A practitioner, as well as being reliable during crunch-time and with a very quick response time.",
        "She is earning a huge reputation for herself as a formidable negotiator, she breaks down complex issues and the clients objective is always paramount."
      ], "Corporate/M&A")
      .concat(q(L26, ["Tan Wei Xian: Always responsive and helpful"])),
    "rachel-chiah": q(L26, [
        "Rachel Chiah is a real stand out. Rachel meets deadlines, works to tight timeframes and provides practical and commercial advice.",
        "Rachel Chiah is a delight to work with - responsive, knowledgeable and not caught up in providing purely legal responses. She is very commercial in her approach."
      ], "Projects and Energy")
  };

  window.SKRINE_TESTIMONIALS = { firm: firm, practices: practices, people: people };
})();
