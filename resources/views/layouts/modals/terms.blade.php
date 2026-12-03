<style>
    #modal-term .modal-dialog {
        max-width: min(900px, calc(100vw - 1rem));
        margin: 4rem auto 1rem;
    }

    #modal-term .modal-title {
        min-width: 0;
        font-size: clamp(1.25rem, 3vw, 2.5rem);
        line-height: 1.2;
        white-space: normal;
        overflow-wrap: anywhere;
        text-align: center;
    }

    #modal-term .modal-body {
        max-height: calc(100vh - 190px);
        overflow-y: auto;
        overflow-wrap: anywhere;
    }

    @media (max-width: 575.98px) {
        #modal-term .modal-dialog {
            margin-top: 2rem;
        }

        #modal-term .modal-header {
            padding: 0.75rem;
        }
    }
</style>

<div class="modal fade" id="modal-term" tabindex="-1" aria-hidden="true"
    data-policy-translation-url="{{ route('policies.translate', 'terms') }}"
    data-policy-source-stored="{{ filled($siteSettings['policy_terms'] ?? null) ? 'true' : 'false' }}"
    data-policy-translation-loading="{{ __('Translating...') }}"
    data-policy-translation-error="{{ __('Translation is unavailable right now.') }}">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-success">
                <div class="modal-header border-success bg-danger">
                    <h1 class="h1 mb-0 modal-title text-white d-flex align-items-center w-100 justify-content-center" id="modal-term-title">
                        {{ __('Terms and Privacy') }}
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if (!empty($localizedPolicies['terms'] ?? ''))
                        <p>{!! nl2br(e($localizedPolicies['terms'])) !!}</p>
                    @else
                    <p>
                        <strong>TERMS OF USE </strong> <br>
                        <strong>1. 利用規約</strong> <br>


制定日 / Effective Date：20XX年XX月XX日<br> 

1.目的<br> 

1.Purpose<br> 
<br> 
本利用規約は、当サイトおよび関連サービス（以下「本サービス」）の利用条件を定めるものです。本サービスには、情報共有、投稿、コメント、イベント告知、求人掲載、店舗・事業者広告、個人間取引に関する情報掲載などが含まれます。<br>
<br> 
These Terms govern the use of this website and related services (the
"Service"), including information sharing, posts, comments, event
announcements, job listings, business advertisements, and peer-to-peer
transaction listings.<br>
<br> 
2. 規約への同意<br> 
<br> 
2. Acceptance of These Terms<br> 
<br> 
本サービスを利用することにより、ユーザーは本規約および関連ポリシーに同意したものとします。同意できない場合は、本サービスを利用しないでください。<br>
<br> 
By using the Service, you agree to these Terms and the related policies.<br>
If you do not agree, do not use the Service.<br>
<br> 
3. 利用資格・アカウント<br> 
<br> 
3. Eligibility and Accounts<br> 
<br> 
ユーザーは、登録時および利用中に正確で最新の情報を提供し、アカウント情報を適切に管理するものとします。他人になりすますこと、アカウントを不正利用すること、または登録情報について意図的に虚偽の説明をすることは禁止します。<br>
<br> 
Users must provide accurate, current information and protect their
account credentials. Impersonation, unauthorized account use, and
intentionally false registration information are prohibited.<br>
<br> 
4. 禁止行為<br> 
<br> 
4. Prohibited Conduct<br> 
<br> 
ユーザーは、以下の行為を行ってはなりません。<br>
<br> 
Users must not:<br> 
<br> 
法律または本規約・関連ポリシーに違反する行為 / Violate applicable
law, these Terms, or related policies.<br>
<br> 
詐欺、詐欺の試み、虚偽表示、なりすまし / Commit or attempt fraud,
make materially false claims, or impersonate others.<br>
<br> 
脅迫、嫌がらせ、差別、ストーキング、他人への攻撃 / Threaten, harass,
discriminate against, stalk, or target others.<br>
<br> 
本人の許可または適切な法的根拠なく個人情報を公開する行為 / Publish
personal information without appropriate permission or lawful basis.<br>
<br> 
著作権、商標権、肖像権その他の権利を侵害する行為 / Infringe
copyright, trademarks, publicity rights, or other rights.<br>
<br> 
違法な商品・サービス、危険な行為、詐欺的な求人やイベントを宣伝する行為
/ Promote illegal goods or services, dangerous conduct, or
fraudulent jobs or events.<br>
<br> 
スパム、無許可の大量勧誘、セキュリティの回避、サービスの妨害 / Send
spam or unauthorized mass solicitations, bypass security, or disrupt
the Service.<br>
<br> 
通報機能を嫌がらせや虚偽申告のために利用する行為 / Abuse reporting
tools to harass others or make knowingly false reports.<br>
<br> 
5. ユーザー投稿<br> 
<br> 
5. User Content<br> 
<br> 
ユーザーは、自身が投稿するコンテンツについて必要な権利を有し、投稿内容が法律および本ポリシーに適合することを確認するものとします。ユーザーは投稿内容について責任を負います。<br>
<br> 
Users must have the necessary rights to submit their content and must
ensure that it complies with applicable law and our policies. Users
remain responsible for their content.<br>
<br> 
ユーザーは、本サービスの運営、表示、配信、宣伝および改善に必要な範囲で、投稿コンテンツを保存、複製、表示、配信するための非独占的な利用許諾を運営者に付与します。この許諾は、投稿が公開されている間およびバックアップ・法令遵守に合理的に必要な期間に適用されます。法律上必要な場合を除き、投稿の所有権が運営者に移転するものではありません。<br>
<br> 
Users grant the Operator a non-exclusive license to host, store,
reproduce, display, distribute, and promote submitted content as
reasonably necessary to operate, provide, and improve the Service. This
does not transfer ownership of the content to the Operator.<br>
<br> 
6. 外部取引・第三者サービス<br> 
<br> 
6. External Transactions and Third-Party Services<br> 
<br> 
本サービス上の投稿、広告、求人、イベント情報は、必ずしも運営者が推奨・保証するものではありません。ユーザー同士の取引や第三者サービスの利用は、各ユーザー自身の判断と責任で行ってください。<br>
<br> 
Listings, advertisements, jobs, and events on the Service are not
necessarily endorsed or verified by the Operator. Users engage in
transactions with other users and use third-party services at their own
discretion and risk.<br>
<br> 
7. 監視、削除、アカウント措置<br> 
<br> 
7. Moderation, Removal, and Account Actions<br> 
<br> 
運営者は、法律または本規約への違反、ユーザーの安全への重大な懸念、詐欺の疑い、権利侵害その他の合理的な理由がある場合、コンテンツの削除・制限、警告、機能制限、アカウント停止等を行うことがあります。緊急性や違反の重大性により、事前通知を行わない場合があります。<br>
<br> 
The Operator may remove or restrict content, issue warnings, limit
features, or suspend or terminate accounts where there is a reasonable
basis, including suspected violations, fraud, rights infringement, or
significant safety concerns. Prior notice may not be possible in urgent
or serious cases.<br>
<br> 
8. サービスの変更・停止<br> 
<br> 
8. Changes or Suspension of the Service<br> 
<br> 
運営者は、合理的な範囲で本サービスの全部または一部を変更、一時停止、終了することがあります。法律上必要な場合を除き、変更や停止によって生じた損失について責任を負わない範囲は、適用法令に従って判断されます。<br>
<br> 
The Operator may modify, suspend, or discontinue all or part of the
Service where reasonably necessary. Any limitation of responsibility for
resulting losses is subject to applicable law.<br>
<br> 
9. 免責および責任の制限<br> 
<br> 
9. Disclaimers and Limitation of Liability<br> 
<br> 
適用法令で認められる範囲において、本サービスは現状有姿で提供され、運営者は投稿の正確性、ユーザーの身元、商品・サービスの品質、求人やイベントの実施等を保証しません。本規約は、法律上排除できない責任を免除するものではありません。<br>
<br> 
To the extent permitted by law, the Service is provided on an "as is"
basis. The Operator does not guarantee the accuracy of user content,
user identity, product or service quality, or the performance of jobs or
events. Nothing in these Terms excludes liability that cannot legally be
excluded.<br>
<br> 
10. 規約の変更<br> 
<br> 
10. Changes to These Terms<br> 
<br> 
運営者は、本サービスや法律の変更に応じて本規約を更新することがあります。重要な変更は、サイト上の告知その他合理的な方法で通知します。<br>
<br> 
The Operator may update these Terms in response to changes in the
Service or applicable law. Material changes will be communicated through
the Site or another reasonable method.<br>
<br> 
11. 準拠法・お問い合わせ<br> 
<br> 
11. Governing Law and Contact<br> 
<br> 
本規約は、抵触法の原則を除き、適用されるフィリピン共和国の法律に従って解釈されます。強行法規により別の法域の保護が適用される場合は、その適用を妨げません。<br>
<br> 
These Terms are intended to be interpreted under applicable laws of the
Republic of the Philippines, excluding conflict-of-law principles,
without limiting any mandatory protections that may apply.<br>
<br> 
運営者 / Operator： XXXXXXXX<br> 
Email： XXXXXXXX<br> 
所在地 / Location： Philippines<br> 
<br> 
2. プライバシーポリシー<br> 
<br> 
Privacy Policy<br> 
<br> 
制定日 / Effective Date：20XX年XX月XX日<br> 
<br> 
1. 目的・適用範囲<br> 
<br> 
1. Purpose and Scope<br> 
<br> 
本ポリシーは、本サービスがユーザーの個人情報をどのように収集、利用、保存、共有、保護するかを説明します。実際の運用に合わせて、収集項目や利用目的を公開前に確認してください。<br>
<br> 
This Policy explains how the Service collects, uses, stores, shares, and
protects personal information. Before publication, confirm that the
listed practices accurately reflect the Service's actual operations.<br>
<br> 
2. 収集する情報<br> 
<br> 
2. Information We May Collect<br> 
<br> 
本サービスは、機能や利用状況に応じて、以下の情報を収集する場合があります。<br>
<br> 
Depending on the features used, we may collect:<br> 
<br> 
アカウント情報（氏名または表示名、メールアドレス、プロフィール情報）
/ Account information, such as name or display name, email address,
and profile details.<br>
<br> 
ユーザーが投稿する情報（投稿、コメント、画像、求人、イベント、広告、取引情報）
/ Content submitted by users, including posts, comments, images, job
listings, events, advertisements, and transaction listings.<br>
<br> 
運営者への連絡内容、通報、問い合わせ / Messages to the Operator,
reports, and support inquiries.<br>
<br> 
利用・端末情報（IPアドレス、ブラウザー、ログ、アクセス日時、Cookie等）
/ Usage and device information, such as IP address, browser, logs,
access times, and cookies, where used.<br>
<br> 
不正利用防止や安全確保のために必要な情報 / Information reasonably
needed to prevent abuse and maintain security.<br>
<br> 
本サービスが実際に収集しない情報は、公開前にこの一覧から削除してください。また、決済機能等を導入する場合は、その情報処理について追記してください。<br>
<br> 
Remove any items that the Service does not actually collect. If payment
processing or other features are added, update this Policy accordingly.<br>
<br> 
3. 利用目的<br> 
<br> 
3. Purposes of Processing<br> 
<br> 
個人情報は、適用法令に従い、以下の目的で利用する場合があります。<br>
<br> 
Subject to applicable law, personal information may be used to:<br> 
<br> 
アカウントの作成・管理、本人確認 / Create and manage accounts and
verify identity where appropriate.<br>
<br> 
投稿、コメント、求人、イベント、広告等の表示・提供 / Display and
provide posts, comments, job listings, events, and advertisements.<br>
<br> 
通報・問い合わせへの対応、紛争や不正利用の確認 / Respond to reports
and inquiries and review disputes or suspected abuse.<br>
<br> 
セキュリティ、不正防止、規約の執行 / Maintain security, prevent
abuse, and enforce our policies.<br>
<br> 
サービスの分析、保守、改善 / Analyze, maintain, and improve the
Service.<br>
<br> 
法令、裁判所命令、適法な行政・法執行機関の要請への対応 / Comply with
legal obligations, court orders, and lawful requests from
authorities.<br>
<br> 
本人の同意または適法な根拠がある場合の連絡・告知 / Send
communications or notices where consent or another lawful basis
permits.<br>
<br> 
4. 処理の法的根拠<br> 
<br> 
4. Legal Basis for Processing<br> 
<br> 
個人情報の処理は、適用されるフィリピンのデータ保護法令に従い、同意、契約の履行、法的義務、正当な利益その他認められる法的根拠に基づいて行います。適用される法的根拠は、処理内容によって異なります。<br>
<br> 
We process personal information on a lawful basis permitted by
applicable Philippine data-protection law, which may include consent,
performance of a contract, legal obligations, legitimate interests, or
another recognized basis. The applicable basis depends on the processing
activity.<br>
<br> 
5. 公開情報・第三者への提供<br> 
<br> 
5. Public Content and Sharing<br> 
<br> 
ユーザーが公開投稿に入力した情報は、サイトの設定や投稿内容に応じて、他のユーザーや一般の閲覧者に表示される場合があります。公開する情報を慎重に選択してください。<br>
<br> 
Information entered into public posts may be visible to other users or
the public depending on the Site's settings. Users should carefully
consider what they publish.<br>
<br> 
運営者は、サービス提供に必要なホスティング、技術サポート、セキュリティ等の委託先に、必要な範囲で情報を共有する場合があります。また、適用法令に基づく場合、権利・安全を守るために必要な場合、または本人の同意その他の適法な根拠がある場合に情報を開示することがあります。<br>
<br> 
We may share information with service providers, such as hosting,
technical support, and security providers, to the extent needed to
operate the Service. We may also disclose information where required by
law, necessary to protect rights or safety, or otherwise supported by
consent or a lawful basis.<br>
<br> 
6. 保存期間<br> 
<br> 
6. Retention<br> 
<br> 
個人情報は、収集目的の達成、アカウント管理、紛争対応、セキュリティ、法令遵守等に必要な期間保存し、その後、適用法令に従って削除、匿名化または安全に処分します。<br>
<br> 
We retain personal information for as long as reasonably necessary for
the purposes described above, including account administration, dispute
handling, security, and legal compliance, and then delete, anonymize, or
securely dispose of it as required by applicable law.<br>
<br> 
7. Cookie等<br> 
<br> 
7. Cookies and Similar Technologies<br> 
<br> 
本サービスは、ログイン状態の維持、設定の保存、利用状況の把握、セキュリティ等のためにCookieその他の技術を使用する場合があります。利用しているCookieや分析ツールの種類に応じて、必要な説明と選択肢を提供します。<br>
<br> 
The Service may use cookies or similar technologies for login sessions,
preferences, usage analytics, and security. We will provide appropriate
information and choices based on the cookies and analytics tools
actually used.<br>
<br> 
8. 情報の安全管理<br> 
<br> 
8. Security<br> 
<br> 
運営者は、個人情報への不正アクセス、紛失、改ざん、漏えい等を防ぐため、合理的な技術的・組織的措置を講じます。ただし、インターネット上の送信や保存に完全な安全性を保証することはできません。<br>
<br> 
The Operator will implement reasonable technical and organizational
safeguards against unauthorized access, loss, alteration, or disclosure.
However, no internet transmission or storage system can be guaranteed to
be completely secure.<br>
<br> 
9. ユーザーの権利<br> 
<br> 
9. User Rights<br> 
<br> 
適用法令に従い、ユーザーは自己の個人情報へのアクセス、訂正、異議申立て、処理の停止・削除その他の権利を有する場合があります。権利の内容や適用条件は、状況および法令により異なります。<br>
<br> 
Subject to applicable law, users may have rights to access, correct,
object to processing, request erasure or blocking, and exercise other
data-protection rights. The scope and availability of these rights
depend on the circumstances and applicable law.<br>
<br> 
10. 未成年者<br> 
<br> 
10. Children<br> 
<br> 
本サービスは、保護者の同意や追加の保護が必要となる年齢層に関する情報を、適用法令に従って取り扱います。保護者等が不適切な個人情報の掲載に気づいた場合は、運営者に連絡してください。<br>
<br> 
We handle information relating to children and age groups requiring
parental consent or additional safeguards in accordance with applicable
law. A parent or guardian who identifies inappropriate disclosure may
contact the Operator.<br>
<br> 
11. 国外移転・外部サービス<br> 
<br> 
11. International Transfers and Third-Party Services<br> 
<br> 
ホスティングや外部サービスの利用により、情報がフィリピン国外で処理・保存される場合があります。その場合、適用される法令に従って必要な保護措置を講じます。外部サービスには、それぞれのプライバシーポリシーが適用される場合があります。<br>
<br> 
Information may be processed or stored outside the Philippines through
hosting or third-party services. Where applicable, we will implement
safeguards required by law. Third-party services may be governed by
their own privacy policies.<br>
<br> 
12. ポリシーの変更・お問い合わせ<br> 
<br> 
12. Changes and Contact<br> 
<br> 
本ポリシーは、サービスや法令の変更に応じて更新されることがあります。個人情報に関する質問や権利行使の申請は、以下の窓口へご連絡ください。<br>
<br> 
This Policy may be updated as the Service or applicable law changes. For
privacy questions or requests to exercise your rights, contact:<br> 
<br> 
Privacy inquiries / 個人情報に関するお問い合わせ： XXXXXXXX<br> 
Email： XXXXXXXX<br> 
Operator / 運営者： XXXXXXXX<br> 
Location / 所在地： Philippines<br> 
                    </p>
                    @endif
                </div>
                <div class="modal-footer border-0">
                    {{-- <form action="#" method="post">
                        @csrf
                        @method('PATCH')
                        <input type="checkbox", name="agree" id="agree">
                        <label for="checkbox">I agree with the terms and policy</label>
                        <button type="button" class="btn btn-outline-warning btn-sm"
                            data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-success btn-sm">{{ __('Submit') }}</button>
                    </form> --}}
                </div>
            </div>
        </div>
    </div>