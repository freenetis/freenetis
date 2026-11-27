<?php
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

require_once __DIR__ . '/AbstractEndPointTestCase.php';

/**
 * Test of member export API end point.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Export_MemberTest extends AbstractEndPointTestCase
{

    /**
     * @covers Export_Member_Api::get_member
     */
    public function testGet_member()
    {
        $this->request_get('/export/member/99999999', NULL, 400);

        $association = new Member_Model(Member_Model::ASSOCIATION);

        if ($association->id)
        {
            $rsp = $this->request_get('/export/member/' . $association->id, NULL, 200);
            $this->assertEquals($association->id, $rsp->body->member->id);
            $this->assertTrue(is_array($rsp->body->emails));
            $this->assertTrue(is_array($rsp->body->phones));
        }
    }

}
