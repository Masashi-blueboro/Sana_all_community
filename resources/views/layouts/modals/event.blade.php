<div class="modal fade" id="modal-event" tabindex="-1" aria-hidden="true"
    data-policy-translation-url="{{ route('policies.translate', 'event') }}"
    data-policy-source-stored="{{ filled($siteSettings['policy_event'] ?? null) ? 'true' : 'false' }}"
    data-policy-translation-loading="{{ __('Translating...') }}"
    data-policy-translation-error="{{ __('Translation is unavailable right now.') }}">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-success">
                <div class="modal-header border-success bg-danger">
                    <h1 class="h1 mb-0 modal-title text-white d-flex align-items-center w-100 justify-content-center" id="modal-event-title">
                        {{ __('Event organizer term') }}
                    </h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start">
                    @if (!empty($localizedPolicies['event'] ?? ''))
                        <p>{!! nl2br(e($localizedPolicies['event'])) !!}</p>
                    @else
                    <p>
                        <strong>イベント開催者規約</strong> <br>
                        <strong>Event Organizer Terms</strong> <br>

<br>
Event Organizer Terms<br>
<br>
制定日 / Effective Date：20XX年XX月XX日<br>
<br>
1. 適用範囲<br>
<br>
1. Scope<br>
<br>
本規約は、本サービスを利用してイベント、集会、講座、交流会その他の催しを告知または募集するユーザーに適用されます。<br>
<br>
These Terms apply to users who announce or organize events, meetups,<br>
classes, gatherings, and other activities through the Service.<br>
<br>
2. 開催者の責任<br>
<br>
2. Organizer Responsibilities<br>
<br>
開催者は、イベントの内容、日時、場所、料金、参加条件、定員、キャンセル条件、主催者の連絡先等について、正確で最新の情報を掲載するものとします。<br>
<br>
Organizers must provide accurate and current information about the<br>
event's content, date, time, venue, fees, eligibility, capacity,<br>
cancellation terms, and contact details.<br>
<br>
開催者は、会場の許可、必要な許認可、保険、安全対策、参加者への説明その他イベント運営に必要な事項を、自ら確認・手配する責任を負います。<br>
<br>
Organizers are responsible for confirming and arranging venue<br>
permissions, required permits, insurance, safety measures, participant<br>
disclosures, and other event requirements.<br>
<br>
3. 禁止されるイベント<br>
<br>
3. Prohibited Events<br>
<br>
違法行為を目的とするイベント、詐欺的な募集、危険性を隠したイベント、差別・嫌がらせを助長するイベント、権利侵害または重大な安全上の問題を伴うイベントは禁止します。<br>
<br>
Events involving illegal activity, fraudulent recruitment, concealed<br>
safety risks, promotion of discrimination or harassment, infringement of<br>
rights, or serious safety concerns are prohibited.<br>
<br>
4. 料金・返金・キャンセル<br>
<br>
4. Fees, Refunds, and Cancellations<br>
<br>
参加料金、返金条件、キャンセル期限、開催中止時の対応は、開催者が明確に表示し、適用法令を遵守してください。運営者が決済や返金を直接処理すると明示していない限り、開催者と参加者が責任を持って対応します。<br>
<br>
Organizers must clearly disclose participation fees, refund terms,<br>
cancellation deadlines, and arrangements if an event is cancelled, and<br>
comply with applicable law. Unless the Operator expressly states that it<br>
processes payments or refunds, these matters are handled by the<br>
organizer and participant.<br>
<br>
5. 参加者の安全と個人情報<br>
<br>
5. Participant Safety and Personal Data<br>
<br>
開催者は、参加者の安全に合理的な配慮をし、収集した個人情報をイベント運営に必要な範囲で適切に取り扱うものとします。参加者の連絡先や写真等を、適切な根拠なく公開・転用してはいけません。<br>
<br>
Organizers must take reasonable steps to protect participant safety and<br>
handle collected personal information only as appropriate for the event.<br>
Do not publish or reuse participants' contact details or images without<br>
an appropriate basis.<br>
<br>
6. 中止・変更・苦情<br>
<br>
6. Cancellations, Changes, and Complaints<br>
<br>
開催者は、日時、場所、内容等を変更または中止する場合、参加者へ速やかに通知してください。参加者からの苦情や返金請求については、開催者が誠実に対応するものとします。<br>
<br>
Organizers must promptly notify participants of material changes or<br>
cancellations and respond fairly to complaints and refund requests.<br>
<br>
7. 運営者の役割<br>
<br>
7. Role of the Operator<br>
<br>
運営者はイベント情報を掲載するためのプラットフォームを提供するものであり、特に明示した場合を除き、イベントの主催者、代理人、保証人ではありません。運営者は、必要に応じて規約違反の掲載を削除・制限することがあります。<br>
<br>
The Operator provides a platform for event information and is not the<br>
event organizer, agent, or guarantor unless expressly stated. The<br>
Operator may remove or restrict listings that violate its policies.<br>
<br>
8. お問い合わせ<br>
<br>
8. Contact<br>
<br>
Event support / イベントに関するお問い合わせ： XXXXXXXX
Email： XXXXXXXX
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