import axios from "axios";
import { getConfig } from "./config/config-helper";

const { searchKey, endpointBase, engineName } = getConfig();
export const ClickStore = (documentId, searchTerm) => {
  axios({
    method: 'post',
    url: `${endpointBase}/api/as/v1/engines/${engineName}/click`,
    headers: {
      'Authorization': `Bearer ${searchKey}`,
      'Content-Type': 'application/json'
    },
    data: {
      "query": searchTerm,
      "document_id": documentId,
    },
  }).then(function (response) {
    console.log(response);
  }).catch(function (error) {
    console.log(error);
  });
}
