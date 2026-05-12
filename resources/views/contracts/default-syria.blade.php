<div class="contract" lang="en">
    <h1 style="text-align:center;">Software Development Agreement</h1>
    <p style="text-align:center; color:#666;">@{{ project.name }} — Version @{{ contract.version }}</p>

    <p>
        This Software Development Agreement (the "Agreement") is entered into on
        @{{ contract.date }} between:
    </p>

    <h2>1. The Parties</h2>
    <p>
        <strong>Service Provider:</strong> @{{ dev_team.name }}<br>
        Address: @{{ dev_team.address }}<br>
        Email: @{{ dev_team.email }} &middot; Phone: @{{ dev_team.phone }}
    </p>
    <p>
        <strong>Client:</strong> @{{ client.name }}<br>
        Address: @{{ client.address }}<br>
        Phone: @{{ client.phone }}
    </p>

    <h2>2. Scope of Work</h2>
    <p>
        The Service Provider will deliver the project titled
        <strong>"@{{ project.name }}"</strong> according to the scope
        agreed below. The Client acknowledges the bilingual description of each
        feature and its agreed price.
    </p>

    @{{ features_table }}

    <h2>3. Total Compensation</h2>
    <p>
        The total compensation for the scope above is
        <strong>@{{ total }}</strong>, payable per the invoicing schedule
        attached separately.
    </p>

    <h2>4. Currency and Payment</h2>
    <p>
        All amounts are denominated in @{{ project.currency }}. Payment terms
        are governed by the invoice(s) issued under this Agreement. Late payments
        may suspend ongoing work without further notice.
    </p>

    <h2>5. Intellectual Property</h2>
    <p>
        Upon full payment, all deliverables and custom source code produced
        specifically for this engagement become the property of the Client.
        Pre-existing tools, libraries, and reusable components remain the
        property of the Service Provider and are licensed to the Client for use
        within the delivered system.
    </p>

    <h2>6. Confidentiality</h2>
    <p>
        Each party agrees to keep confidential all non-public information
        received from the other during the engagement, and not to disclose such
        information to third parties without prior written consent.
    </p>

    <h2>7. Warranty &amp; Liability</h2>
    <p>
        The Service Provider warrants that the deliverables will substantially
        conform to the agreed scope. Either party's aggregate liability under
        this Agreement is limited to the total amount paid to the Service
        Provider hereunder.
    </p>

    <h2>8. Governing Law</h2>
    <p>
        This Agreement is governed by the laws of the Syrian Arab Republic.
        Disputes shall be resolved by good-faith negotiation; failing which,
        each party retains the right to seek remedies before the competent
        courts of Damascus.
    </p>

    <h2>9. Signatures</h2>
    <p>
        Each party agrees to the terms above by signing below.
    </p>
</div>

<div class="contract-ar" dir="rtl" lang="ar" style="margin-top:2rem; padding-top:1rem; border-top:1px dashed #ccc;">
    <h1 style="text-align:center;">اتفاقية تطوير برمجيات</h1>
    <p style="text-align:center; color:#666;">@{{ project.name }} — الإصدار @{{ contract.version }}</p>

    <p>
        تُبرم هذه الاتفاقية بتاريخ @{{ contract.date }} بين:
    </p>

    <p>
        <strong>مقدم الخدمة:</strong> @{{ dev_team.name }}<br>
        العنوان: @{{ dev_team.address }}<br>
        البريد: @{{ dev_team.email }} &middot; الهاتف: @{{ dev_team.phone }}
    </p>
    <p>
        <strong>العميل:</strong> @{{ client.name }}<br>
        العنوان: @{{ client.address }}<br>
        الهاتف: @{{ client.phone }}
    </p>

    <p>
        يقوم مقدم الخدمة بتنفيذ مشروع <strong>"@{{ project.name }}"</strong>
        وفق نطاق العمل المتفق عليه أدناه، ويُقرّ العميل بقبوله للوصف الثنائي
        اللغة لكل ميزة والسعر المتفق عليه لها.
    </p>

    <p>
        المبلغ الإجمالي للمشروع هو <strong>@{{ total }}</strong>،
        ويُسدّد وفق جدول الفواتير المرفق منفصلاً.
    </p>

    <p>
        تخضع هذه الاتفاقية لقوانين الجمهورية العربية السورية، وتسوى أي
        خلافات بالتفاوض ودياً، وبخلاف ذلك يحق لكل طرف اللجوء إلى المحاكم
        المختصة في دمشق.
    </p>
</div>
