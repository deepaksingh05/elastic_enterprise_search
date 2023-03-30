import React from "react";

export default class RenderDescription extends React.Component {
  render() {
    const result = this.props.result;

    let drugClass = this.props.result.field_drug_class != undefined? JSON.stringify(this.props.result.field_drug_class.raw).replaceAll('"','').replaceAll(']','').replaceAll('[','') :''
    let drugBrand = this.props.result.field_drug_brand != undefined? JSON.stringify(this.props.result.field_drug_brand.raw).replaceAll('"','').replaceAll(']','').replaceAll('[','') :''
    let disease = this.props.result.field_disease!= undefined? JSON.stringify( this.props.result.field_disease.raw ).replaceAll('"','').replaceAll(']','').replaceAll('[','') : ''


    let body_summary = (result.body_summary.snippet) ? result.body_summary.raw.trim() : '';
    let body = (result.body.snippet) ? result.body.raw.trim() : "";

    body = body_summary !== '' ? body_summary : body; body = this.truncate(body, 500, true);
    return (
    <>
      { JSON.stringify( result.path.raw ).includes('ibd') && drugClass!='' ?
        <>
          <p className="ibdValue"><span className="ibdKey">Drug Class: </span>{drugClass}</p>
          <p className="ibdValue"><span className="ibdKey">Drug Brand: </span><span dangerouslySetInnerHTML={{ __html: drugBrand.replaceAll("®","<sup>®</sup>") }} /></p>
          <p className="ibdValue"><span className="ibdKey">Disease: </span>{disease}</p>
        </>
      : null}
      <div className="sui-result__value"
        dangerouslySetInnerHTML={{ __html: body }}
      />
    </>
    )
  }

  truncate(str, n, useWordBoundary) {

    if (str === 'undefined' || str === null) { return ""; }

    str = str.trim();

    if (str.length <= n) { return str; }
    const subString = str.substr(0, n - 1); // the original check
    return (useWordBoundary
      ? subString.substr(0, subString.lastIndexOf(" "))
      : subString) + "&hellip;";
  }
}
